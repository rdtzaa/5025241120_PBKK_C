<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\EventModel;

/**
 * Dasar area manajemen. Super Admin melihat semua data; Event Organizer hanya acara miliknya
 * (otorisasi berbasis kepemilikan data, PRD bab 3 & 10.2).
 */
abstract class AdminController extends BaseController
{
    /** Builder acara yang sudah dibatasi sesuai peran. */
    protected function scopedEvents(): EventModel
    {
        $model = model(EventModel::class, false);
        if ($org = $this->organizerScope()) {
            $model->where('events.organizer_id', $org);
        }

        return $model;
    }

    /** Daftar acara (id, nama) untuk dropdown filter. */
    protected function eventOptions(bool $includeArchived = true): array
    {
        $q = $this->scopedEvents()->select('events.id, events.event_name, events.event_date, events.status')->orderBy('events.event_date', 'DESC');
        if (! $includeArchived) {
            $q->where('events.status !=', 'archived');
        }

        return $q->findAll();
    }

    protected function managedEvent(int $id, bool $withDeleted = false): array
    {
        $model = model(EventModel::class, false);
        if ($withDeleted) {
            $model->withDeleted();
        }
        $event = $model->find($id);
        if (! $event || ! $this->canManageEvent($event)) {
            $this->notFound('Acara tidak ditemukan.');
        }

        return $event;
    }

    /** Klausa SQL mentah untuk membatasi query agregat ke acara organizer. */
    protected function scopeSql(string $alias = 'e'): string
    {
        $org = $this->organizerScope();

        return $org ? " AND {$alias}.organizer_id = " . (int) $org : '';
    }
}
