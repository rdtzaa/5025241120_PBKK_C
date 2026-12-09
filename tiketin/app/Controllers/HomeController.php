<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;

class HomeController extends BaseController
{
    public function index()
    {
        $events = model(EventModel::class);
        $catSlug = (string) $this->request->getGet('category');

        $categories = model(EventCategoryModel::class)
            ->select('event_categories.*, (SELECT COUNT(*) FROM events e WHERE e.category_id = event_categories.id AND e.status = "published" AND e.deleted_at IS NULL AND e.event_date >= CURDATE()) AS event_count', false)
            ->orderBy('id')
            ->findAll();

        $popular = $events->publicListing()->orderBy('total_sold', 'DESC')->orderBy('events.event_date')->findAll(5);

        $latestQ = model(EventModel::class)->publicListing();
        if ($catSlug !== '') {
            $latestQ->where('event_categories.slug', $catSlug);
        }
        $latest = $latestQ->orderBy('events.created_at', 'DESC')->findAll(10);

        $activeCat = null;
        foreach ($categories as $c) {
            if ($c['slug'] === $catSlug) {
                $activeCat = $c;
            }
        }

        $cities = model(EventModel::class)->builder()->select('city')->distinct()
            ->where('status', 'published')->where('deleted_at', null)->where('event_date >=', date('Y-m-d'))
            ->orderBy('city')->get()->getResultArray();

        return view('home/index', [
            'title'      => '',
            'active'     => 'home',
            'mainClass'  => 'tk-container',
            'categories' => $categories,
            'popular'    => $popular,
            'latest'     => $latest,
            'activeCat'  => $activeCat,
            'cities'     => array_column($cities, 'city'),
        ]);
    }
}
