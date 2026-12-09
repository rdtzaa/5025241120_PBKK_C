<?php

namespace App\Controllers\Admin;

use App\Models\EventCategoryModel;
use App\Models\EventModel;

/** Master data kategori acara (khusus Super Admin). */
class EventCategoryController extends AdminController
{
    public const ICONS = ['mortarboard', 'music-note-beamed', 'book', 'flag', 'people', 'mic', 'trophy', 'palette', 'camera', 'cup-hot', 'heart-pulse', 'controller', 'film', 'globe2'];
    public const COLORS = ['#1932B9', '#C536A4', '#172029', '#BF0000', '#373737', '#146C3A', '#8A4B00'];

    public function index()
    {
        $cats = model(EventCategoryModel::class)
            ->select('event_categories.*, (SELECT COUNT(*) FROM events e WHERE e.category_id = event_categories.id AND e.deleted_at IS NULL) AS event_count')
            ->orderBy('id')->findAll();
        $editing = null;
        if ($id = (int) $this->request->getGet('edit')) {
            $editing = model(EventCategoryModel::class)->find($id);
        }

        return view('admin/categories/index', [
            'title'   => 'Kategori acara',
            'nav'     => 'eventcats',
            'cats'    => $cats,
            'editing' => $editing,
            'icons'   => self::ICONS,
            'colors'  => self::COLORS,
        ]);
    }

    public function create()
    {
        return $this->save(null);
    }

    public function update(int $id)
    {
        $cat = model(EventCategoryModel::class)->find($id) ?? $this->notFound();

        return $this->save($cat);
    }

    public function delete(int $id)
    {
        $cat = model(EventCategoryModel::class)->find($id) ?? $this->notFound();
        if (model(EventModel::class)->where('category_id', $id)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'Kategori "' . $cat['category_name'] . '" masih dipakai oleh acara, tidak bisa dihapus.');
        }
        model(EventCategoryModel::class)->delete($id);
        service('activity')->log('Hapus kategori acara', $cat['category_name']);

        return redirect()->to(site_url('admin/event-categories'))->with('success', 'Kategori dihapus.');
    }

    private function save(?array $cat)
    {
        $rules = [
            'category_name' => ['label' => 'Nama kategori', 'rules' => 'required|max_length[80]|is_unique[event_categories.category_name,id,' . ($cat['id'] ?? 0) . ']'],
            'description'   => ['label' => 'Deskripsi', 'rules' => 'permit_empty|max_length[255]'],
            'color'         => ['label' => 'Warna', 'rules' => 'required|in_list[' . implode(',', self::COLORS) . ']'],
            'icon'          => ['label' => 'Ikon', 'rules' => 'required|in_list[' . implode(',', self::ICONS) . ']'],
        ];
        if (! $this->validate($rules)) {
            return redirect()->to(site_url('admin/event-categories' . ($cat ? '?edit=' . $cat['id'] : '')))->withInput()->with('errors', $this->validator->getErrors());
        }
        $d    = $this->validator->getValidated();
        $data = ['category_name' => trim($d['category_name']), 'description' => trim((string) ($d['description'] ?? '')), 'color' => $d['color'], 'icon' => $d['icon']];
        $slug = url_title($data['category_name'], '-', true) ?: 'kategori';
        $base = $slug;
        for ($i = 2; model(EventCategoryModel::class)->withDeleted()->where('slug', $slug)->where('id !=', $cat['id'] ?? 0)->countAllResults() > 0; $i++) {
            $slug = $base . '-' . $i;
        }
        $data['slug'] = $slug;
        if ($cat) {
            model(EventCategoryModel::class)->update($cat['id'], $data);
        } else {
            model(EventCategoryModel::class)->insert($data);
        }
        service('activity')->log($cat ? 'Ubah kategori acara' : 'Tambah kategori acara', $data['category_name']);

        return redirect()->to(site_url('admin/event-categories'))->with('success', 'Kategori "' . $data['category_name'] . '" tersimpan.');
    }
}
