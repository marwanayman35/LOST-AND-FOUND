<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Services\ImageUploader;
use App\Services\ItemPolicy;
use App\Services\ItemWorkflow;
use App\Services\Matching\ItemMatcher;
use App\Services\UploadException;

/**
 * Lost and found items: search, details, report, edit, delete, mark as returned, and "My items".
 */
final class ItemController extends Controller
{
    private const RULES = [
        'type'             => 'required|in:lost,found',
        'title'            => 'required|min:3|max:150',
        'category_id'      => 'required|integer|exists:categories,id',
        'location_id'      => 'required|integer|exists:locations,id',
        'location_details' => 'max:255',
        'item_date'        => 'required|date|before_or_today',
        'description'      => 'required|min:10|max:5000',
    ];

    private const LABELS = [
        'type'             => 'Type',
        'title'            => 'Title',
        'category_id'      => 'Category',
        'location_id'      => 'Location',
        'location_details' => 'Location details',
        'item_date'        => 'Date',
        'description'      => 'Description',
    ];

    private const MESSAGES = [
        'type.required'        => 'Please choose Lost or Found.',
        'type.in'              => 'Please choose Lost or Found.',
        'title.min'            => 'The title must be between 3 and 150 characters.',
        'title.max'            => 'The title must be between 3 and 150 characters.',
        'category_id.required' => 'Please choose a category.',
        'location_id.required' => 'Please choose a location.',
        'item_date.required'   => 'Please choose the date.',
        'description.min'      => 'Please write a description of at least 10 characters.',
    ];

    private Item $items;
    private ImageUploader $uploader;

    public function __construct()
    {
        $this->items    = new Item();
        $this->uploader = new ImageUploader();
    }

    // GET /search
    public function search(Request $request): void
    {
        $filters = $this->searchFilters($request);

        $this->view('items/search', [
            'pageTitle'  => 'Search',
            'filters'    => $filters,
            'items'      => $this->items->search($filters),
            'categories' => (new Category())->allByName(),
            'locations'  => (new Location())->allByName(),
        ]);
    }

    // GET /items/{id}
    public function show(Request $request, string $id): void
    {
        $item = $this->items->findWithDetails((int) $id);
        $user = Auth::user();

        if ($item === null || !ItemPolicy::canView($item, $user)) {
            $this->notFound('This item does not exist or is not available.');
            return;
        }

        $matcher = ItemMatcher::fromConfig($this->items);

        $this->view('items/show', [
            'pageTitle'   => $item['title'],
            'item'        => $item,
            'user'        => $user,
            'matches'     => $matcher->matchesFor($item),
            'matchNote'   => $matcher->describe($item),
        ]);
    }

    // GET /items/create  (?type=lost or ?type=found pre-selects the type)
    public function create(Request $request): void
    {
        $this->requireLogin();

        $type = (string) $request->input('type', '');
        $this->showForm(null, [
            'type'        => in_array($type, [Item::TYPE_LOST, Item::TYPE_FOUND], true) ? $type : '',
            'title'       => '', 'category_id' => '', 'location_id' => '', 'location_details' => '',
            'item_date'   => date('Y-m-d'), 'description' => '', 'image_path' => null,
        ]);
    }

    // POST /items
    public function store(Request $request): void
    {
        $this->requireLogin();

        $data = $request->only(Item::FIELDS);
        $errors = $this->validate($data, $request);
        if ($errors !== []) {
            $this->showForm(null, $data + ['image_path' => null], $errors);
            return;
        }

        try {
            $photo = $this->uploader->store($request->file('photo'));
        } catch (UploadException $error) {
            $this->showForm(null, $data + ['image_path' => null], ['photo' => $error->getMessage()]);
            return;
        }

        $this->items->create((int) Auth::id(), $data, $photo);

        Session::flash('success', 'Report sent! It will appear after an admin checks it.');
        $this->redirect('my-items');
    }

    // GET /items/{id}/edit
    public function edit(Request $request, string $id): void
    {
        $this->requireLogin();

        $item = $this->editableItem((int) $id);
        if ($item !== null) {
            $this->showForm((int) $id, $item);
        }
    }

    // POST /items/{id}
    public function update(Request $request, string $id): void
    {
        $this->requireLogin();

        $item = $this->editableItem((int) $id);
        if ($item === null) {
            return;
        }

        $data = $request->only(Item::FIELDS);
        $errors = $this->validate($data, $request);
        if ($errors !== []) {
            $this->showForm((int) $id, $data + ['image_path' => $item['image_path']], $errors);
            return;
        }

        // Keep the old photo, unless a new one was uploaded
        try {
            $newPhoto = $this->uploader->store($request->file('photo'));
        } catch (UploadException $error) {
            $form = $data + ['image_path' => $item['image_path']];
            $this->showForm((int) $id, $form, ['photo' => $error->getMessage()]);
            return;
        }

        $photo = $item['image_path'];
        if ($newPhoto !== null) {
            $this->uploader->delete($item['image_path']);
            $photo = $newPhoto;
        }

        $this->items->update((int) $id, $data, $photo);

        Session::flash('success', 'Changes saved. The item will appear again after an admin checks it.');
        $this->redirect('my-items');
    }

    // POST /items/{id}/delete
    public function destroy(Request $request, string $id): void
    {
        $this->requireLogin();

        $item = $this->items->find((int) $id);
        if ($item === null || !ItemPolicy::canDelete($item, Auth::user())) {
            Session::flash('error', 'You cannot delete this item.');
            $this->redirect('my-items');
        }

        // Deletes the photo file and the item, then tells the listeners (notification, audit log)
        (new ItemWorkflow($this->items, null, $this->uploader))->delete($item, Auth::id());

        Session::flash('success', 'The item was deleted.');

        // An admin deleting someone else's item goes back to the admin list
        $this->redirect(ItemPolicy::isOwner($item, Auth::user()) ? 'my-items' : 'admin/items');
    }

    // POST /items/{id}/resolve
    public function resolve(Request $request, string $id): void
    {
        $this->requireLogin();

        $item = $this->items->find((int) $id);
        if ($item === null || !ItemPolicy::isOwner($item, Auth::user())) {
            Session::flash('error', 'Only the person who reported this item can mark it as returned.');
            $this->redirect('my-items');
        }

        if (!ItemPolicy::canResolve($item, Auth::user())) {
            Session::flash('error', 'Only verified items can be marked as returned.');
            $this->redirect('items/' . $id);
        }

        (new ItemWorkflow($this->items))->resolve($item, Auth::id());

        Session::flash('success', 'Great! The item is marked as returned.');
        $this->redirect('items/' . $id);
    }

    // GET /my-items
    public function mine(Request $request): void
    {
        $this->requireLogin();

        $matcher = ItemMatcher::fromConfig($this->items);
        $items = $this->items->forUser((int) Auth::id());

        // For each verified item, count its possible matches (shown as a small note)
        foreach ($items as &$item) {
            $item['match_count'] = count($matcher->matchesFor($item));
        }
        unset($item);

        $this->view('items/mine', ['pageTitle' => 'My items', 'items' => $items]);
    }

    /**
     * The item the logged-in user may edit, or null after flashing why not (and redirecting).
     *
     * @return array<string, mixed>|null
     */
    private function editableItem(int $id): ?array
    {
        $item = $this->items->find($id);
        $user = Auth::user();

        if ($item === null || !ItemPolicy::isOwner($item, $user)) {
            Session::flash('error', 'Item not found, or it is not yours.');
            $this->redirect('my-items');
        }

        if (!ItemPolicy::canEdit($item, $user)) {
            Session::flash('error', 'Returned items cannot be edited.');
            $this->redirect('my-items');
        }

        return $item;
    }

    /**
     * Check the form and the photo.
     *
     * @param  array<string, mixed> $data
     * @return array<string, string> field => message
     */
    private function validate(array $data, Request $request): array
    {
        $validator = new Validator(Database::getInstance()->pdo());
        $validator->validate($data, self::RULES, self::LABELS, self::MESSAGES);
        $errors = $validator->errors();

        $photoError = $this->uploader->validate($request->file('photo'));
        if ($photoError !== null) {
            $errors['photo'] = $photoError;
        }

        return $errors;
    }

    /**
     * The search filters from the address bar, cleaned: unknown values are ignored.
     *
     * @return array{q: string, type: string, category: int, location: int, date_from: string, date_to: string}
     */
    private function searchFilters(Request $request): array
    {
        $type = (string) $request->input('type', 'all');
        $validDate = fn (string $value): string =>
            (new Validator())->validate(['d' => $value], ['d' => 'date']) ? $value : '';

        return [
            'q'         => mb_substr($request->string('q'), 0, 100),
            'type'      => in_array($type, [Item::TYPE_LOST, Item::TYPE_FOUND], true) ? $type : 'all',
            'category'  => max(0, (int) $request->input('category', 0)),
            'location'  => max(0, (int) $request->input('location', 0)),
            'date_from' => $validDate($request->string('date_from')),
            'date_to'   => $validDate($request->string('date_to')),
        ];
    }

    /**
     * @param array<string, mixed>  $item
     * @param array<string, string> $errors
     */
    private function showForm(?int $id, array $item, array $errors = []): void
    {
        $this->view('items/form', [
            'pageTitle'  => $id === null ? 'Report an item' : 'Edit item',
            'id'         => $id,
            'item'       => $item,
            'errors'     => $errors,
            'categories' => (new Category())->allByName(),
            'locations'  => (new Location())->allByName(),
        ]);
    }
}
