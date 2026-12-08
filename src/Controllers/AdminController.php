<?php
declare(strict_types=1);

namespace App\Controllers;

use App\{Auth, Database, Taxonomy};

final class AdminController
{
    public function index(array $p = []): void
    {
        $this->requireAdmin();
        echo view('admin/index', [
            'title' => 'Admin',
            'categories' => Taxonomy::all('categories'),
            'tags' => Taxonomy::all('tags'),
            'users' => Database::pdo()->query('SELECT id, name, email, role FROM users ORDER BY id')->fetchAll(),
        ]);
    }

    public function createTerm(array $p): void
    {
        $this->requireAdmin();
        [$error] = Taxonomy::create($p['table'], (string)($_POST['name'] ?? ''));
        flash($error ? 'danger' : 'success', $error ?? 'Saved.');
        redirect('/admin');
    }

    public function deleteTerm(array $p): void
    {
        $this->requireAdmin();
        Taxonomy::delete($p['table'], (int)$p['id']);
        flash('success', 'Deleted.');
        redirect('/admin');
    }

    public function setRole(array $p): void
    {
        $admin = $this->requireAdmin();
        $role = (string)($_POST['role'] ?? '');
        if (!in_array($role, ['admin', 'author', 'reader'], true)) {
            abort(422, 'Invalid role.');
        }
        if ((int)$p['id'] === (int)$admin['id']) {
            flash('warning', 'You cannot change your own role.');
            redirect('/admin');
        }
        Database::pdo()->prepare('UPDATE users SET role = :r WHERE id = :id')->execute(['r' => $role, 'id' => (int)$p['id']]);
        flash('success', 'Role updated.');
        redirect('/admin');
    }

    private function requireAdmin(): array
    {
        $user = Auth::user();
        if ($user === null) {
            redirect('/login');
        }
        if ($user['role'] !== 'admin') {
            abort(403, 'Administrators only.');
        }
        return $user;
    }
}
