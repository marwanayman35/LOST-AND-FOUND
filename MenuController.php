<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\MenuItem;
use App\Services\Menu\MenuBuilder;

/**
 * Admin page to create, read, update and delete the items of the dynamic menu.
 * Admins only.
 */
final class MenuController extends Controller
{
    private const RULES = [
        'title'      => 'required|max:60',
        'url'        => 'max:255',
        'parent_id'  => 'integer|exists:menus,id',
        'sort_order' => 'required|integer',
        'visible_to' => 'required|in:all,guest,member,admin',
    ];

    private const LABELS = [
        'title'      => 'Title',
        'url'        => 'Link',
        'parent_id'  => 'Parent',
        'sort_order' => 'Order',
        'visible_to' => 'Visible to',
    ];

    private MenuItem $menus;

    public function __construct()
    {
        $this->menus = new MenuItem();
    }

    // GET /admin/menus
    public function index(Request $request): void
    {
        $this->requireRole(Auth::ROLE_ADMIN);

        $this->view('admin/menus/index', [
            'pageTitle' => 'Manage menu',
            'rows'      => MenuBuilder::flatten($this->menus->fullTree()),
        ]);
    }

    // GET /admin/menus/create
    public function create(Request $request): void
    {
        $this->requireRole(Auth::ROLE_ADMIN);

        $this->showForm(null, [
            'title' => '', 'url' => '', 'parent_id' => (string) $request->input('parent_id', ''),
            'sort_order' => '0', 'visible_to' => MenuBuilder::VISIBLE_ALL, 'is_active' => 1,
        ]);
    }

    // POST /admin/menus
    public function store(Request $request): void
    {
        $this->requireRole(Auth::ROLE_ADMIN);

        $data = $this->input($request);
        $errors = $this->validate($data, null);
        if ($errors !== []) {
            $this->showForm(null, $data, $errors);
            return;
        }

        $this->menus->create($data);
        Session::flash('success', 'Menu item "' . $data['title'] . '" was added.');
        $this->redirect('admin/menus');
    }

    // GET /admin/menus/{id}/edit
    public function edit(Request $request, string $id): void
    {
        $this->requireRole(Auth::ROLE_ADMIN);

        $item = $this->menus->find((int) $id);
        if ($item === null) {
            $this->notFound('This menu item does not exist.');
            return;
        }

        $this->showForm((int) $id, $item);
    }

    // POST /admin/menus/{id}
    public function update(Request $request, string $id): void
    {
        $this->requireRole(Auth::ROLE_ADMIN);

        if ($this->menus->find((int) $id) === null) {
            $this->notFound('This menu item does not exist.');
            return;
        }

        $data = $this->input($request);
        $errors = $this->validate($data, (int) $id);
        if ($errors !== []) {
            $this->showForm((int) $id, $data, $errors);
            return;
        }

        $this->menus->update((int) $id, $data);
        Session::flash('success', 'Menu item "' . $data['title'] . '" was saved.');
        $this->redirect('admin/menus');
    }

    // POST /admin/menus/{id}/delete
    public function destroy(Request $request, string $id): void
    {
        $this->requireRole(Auth::ROLE_ADMIN);

        $item = $this->menus->find((int) $id);
        if ($item === null) {
            $this->notFound('This menu item does not exist.');
            return;
        }

        // The database deletes the sub-items too (ON DELETE CASCADE)
        $subItems = count($this->menus->descendantIds((int) $id));
        $this->menus->delete((int) $id);

        $message = 'Menu item "' . $item['title'] . '" was deleted';
        if ($subItems > 0) {
            $message .= ' together with ' . $subItems . ' sub-item' . ($subItems === 1 ? '' : 's');
        }
        Session::flash('success', $message . '.');
        $this->redirect('admin/menus');
    }

    /** @return array<string, mixed> */
    private function input(Request $request): array
    {
        $data = $request->only(MenuItem::FIELDS);
        $data['is_active'] = $request->input('is_active') === '1' ? 1 : 0;
        return $data;
    }

    /**
     * The rules of the Validator plus two checks it cannot do on its own.
     *
     * @param  array<string, mixed> $data
     * @return array<string, string> field => message
     */
    private function validate(array $data, ?int $id): array
    {
        $validator = new Validator(Database::getInstance()->pdo());
        $validator->validate($data, self::RULES, self::LABELS);
        $errors = $validator->errors();

        // Links must be a page of this site or a normal web address (never "javascript:" and the like)
        $url = (string) ($data['url'] ?? '');
        $hasScheme = preg_match('#^[a-z][a-z0-9+.\-]*:#i', $url) === 1;
        if (!isset($errors['url']) && $hasScheme && !preg_match('#^https?://#i', $url)) {
            $errors['url'] = 'The link must be a page of this site (for example search or items/create)'
                . ' or start with http:// or https://.';
        }

        // An item cannot be its own parent, or be put under one of its own sub-items
        $parentId = ($data['parent_id'] ?? '') === '' ? null : (int) $data['parent_id'];
        if (!isset($errors['parent_id']) && $id !== null && $this->menus->wouldCreateLoop($id, $parentId)) {
            $errors['parent_id'] = 'An item cannot be placed under itself or under one of its own sub-items.';
        }

        return $errors;
    }

    /**
     * @param array<string, mixed>  $item
     * @param array<string, string> $errors
     */
    private function showForm(?int $id, array $item, array $errors = []): void
    {
        // The "Parent" choices: every item except this one and its own sub-items
        $excluded = $id === null ? [] : [$id, ...$this->menus->descendantIds($id)];
        $parentOptions = array_values(array_filter(
            MenuBuilder::flatten($this->menus->fullTree()),
            fn (array $row): bool => !in_array($row['node']->id, $excluded, true)
        ));

        $this->view('admin/menus/form', [
            'pageTitle'     => $id === null ? 'Add menu item' : 'Edit menu item',
            'id'            => $id,
            'item'          => $item,
            'errors'        => $errors,
            'parentOptions' => $parentOptions,
            'visibility'    => MenuBuilder::VISIBILITY_LABELS,
        ]);
    }
}
