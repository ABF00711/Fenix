<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Menu;
class MenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        $menus = [
            [
                'uid' => 'home',
                'title' => 'Home',
                'icon' => 'Home',
                'href' => '/dashboard',
                'active' => 1,
                'order' => 1,
            ],

            [
                'uid' => 'reseller',
                'title' => 'Reseller',
                'icon' => 'UserCheck',
                'expanded' => true,
                'active' => 1,
                'order' => 2,
                'children' => [
                    ['uid' => 'add-resellers', 'title' => 'Add Reseller', 'href' => '/resellers/create', 'active' => 1, 'order' => 1],
                    ['uid' => 'all-reseller', 'title' => 'All Reseller', 'href' => '/resellers/index', 'active' => 1, 'order' => 2],
                ]
            ],

            [
                'uid' => 'subreseller',
                'title' => 'Subreseller',
                'icon' => 'UserPlus',
                'expanded' => true,
                'active' => 1,
                'order' => 3,
                'children' => [
                    ['uid' => 'all-subreseller', 'title' => 'All Subreseller', 'href' => '/subresellers/index', 'active' => 1, 'order' => 1],
                    ['uid' => 'add-subreseller', 'title' => 'Add Subreseller', 'href' => '/subresellers/create', 'active' => 1, 'order' => 2],
                ]
            ],

            [
                'uid' => 'users',
                'title' => 'Users',
                'icon' => 'Users',
                'expanded' => true,
                'active' => 1,
                'order' => 4,
                'children' => [
                    ['uid' => 'add-user', 'title' => 'Add User', 'href' => '/customers/create', 'active' => 1, 'order' => 1],
                    ['uid' => 'all-users', 'title' => 'All Users', 'href' => '/customers/index', 'active' => 1, 'order' => 2],
                    ['uid' => 'demo', 'title' => 'Demo', 'href' => '/customers/index?type=test', 'active' => 1, 'order' => 3],
                ]
            ],

            [
                'uid' => 'channel',
                'title' => 'Channel',
                'icon' => 'TvMinimalPlay',
                'expanded' => true,
                'active' => 1,
                'order' => 5,
                'children' => [
                    ['uid' => 'all-channel', 'title' => 'All Channels', 'href' => '/channels/index', 'active' => 1, 'order' => 1],
                ]
            ],

            [
                'uid' => 'transactions',
                'title' => 'Transaction',
                'icon' => 'Coins',
                'href' => '/transactions/index',
                'active' => 1,
                'order' => 6,
            ],

            [
                'uid' => 'import',
                'title' => 'Search and Import',
                'icon' => 'Search',
                'href' => '/movie_vod/import',
                'active' => 1,
                'order' => 7,
            ],

            [
                'uid' => 'movie_vod',
                'title' => 'Movie/VOD',
                'icon' => 'PlayCircle',
                'href' => '/movie_vod/index',
                'active' => 1,
                'order' => 8,
            ],

            [
                'uid' => 'series',
                'title' => 'Series',
                'icon' => 'Tv',
                'href' => '/series/index',
                'active' => 1,
                'order' => 9,
            ],

            [
                'uid' => 'movie_match',
                'title' => 'Movie Match',
                'icon' => 'CheckSquare',
                'href' => '/movie_match/index',
                'active' => 1,
                'order' => 10,
            ],

            [
                'uid' => 'notifications',
                'title' => 'Notifications',
                'icon' => 'Bell',
                'href' => '/notifications/index',
                'active' => 1,
                'order' => 11,
            ],
        ];

        foreach ($menus as $menu) {
            $children = $menu['children'] ?? [];
            unset($menu['children']);

            $parent = Menu::create($menu);

            foreach ($children as $child) {
                $child['parent_id'] = $parent->id;
                Menu::create($child);
            }
        }
    }

}
