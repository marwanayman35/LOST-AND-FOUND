<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Models\Item;
use App\Services\ItemWorkflow;
use App\Services\WorkflowException;

/**
 * Admin list of all items, and the Verify / Reject buttons.
 * (Delete uses the normal POST /items/{id}/delete, which allows admins.)
 */
final class ItemController extends Controller
{
    private Item $items;

    public function __construct()
    {
        $this->items = new Item();
    }

    // GET /admin/items  (?status=...&type=...)
    public function index(Request $request): void
    {
        $this->requireRole(Auth::ROLE_ADMIN);

        $filters = [
            'status' => (string) $request->input('status', ''),
            'type'   => (string) $request->input('type', ''),
        ];

        $this->view('admin/items/index', [
            'pageTitle' => 'Manage items',
            'filters'   => $filters,
            'items'     => $this->items->adminList($filters),
        ]);
    }

    // POST /admin/items/{id}/verify
    public function verify(Request $request, string $id): void
    {
        $this->requireRole(Auth::ROLE_ADMIN);

        $this->change($request, (int) $id, function (array $item, ItemWorkflow $workflow): string {
            $workflow->verify($item, Auth::id());
            return 'The item is verified and now visible to everyone.';
        });
    }

    // POST /admin/items/{id}/reject  (field "note" = optional reason for the owner)
    public function reject(Request $request, string $id): void
    {
        $this->requireRole(Auth::ROLE_ADMIN);

        $this->change($request, (int) $id, function (array $item, ItemWorkflow $workflow) use ($request): string {
            $workflow->reject($item, Auth::id(), $request->string('note'));
            return 'The item was rejected. The owner was told.';
        });
    }

    /**
     * Find the item, run the change, flash the result and go back to the page the admin came from.
     *
     * @param callable(array<string, mixed>, ItemWorkflow): string $action gives back the success message
     */
    private function change(Request $request, int $id, callable $action): never
    {
        $item = $this->items->find($id);

        if ($item === null) {
            Session::flash('error', 'Item not found.');
        } else {
            try {
                Session::flash('success', $action($item, new ItemWorkflow($this->items)));
            } catch (WorkflowException $error) {
                Session::flash('error', $error->getMessage());
            }
        }

        $this->redirect(self::backTo($request->string('back')));
    }

    /**
     * Where to go after an action: only the two admin lists are allowed (with their filters),
     * so the hidden "back" field cannot send the admin to another site.
     */
    public static function backTo(string $back): string
    {
        if (preg_match('#^admin/(dashboard|items)(\?[a-z_=&]*)?$#', $back) === 1) {
            return $back;
        }

        return 'admin/items';
    }
}
