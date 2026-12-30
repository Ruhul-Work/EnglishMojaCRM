<?php

/*
|--------------------------------------------------------------------------
| English Moja CRM settings
|--------------------------------------------------------------------------
| Permissions are synced into the database by the PermissionSeeder
| (php artisan db:seed --class=PermissionSeeder). Adding a permission here
| and re-running the seeder makes it available on the roles screen.
*/

return [

    'brand' => [
        'name' => 'English Moja',
        'site' => 'englishmoja.com',
        'version' => 'v51',
    ],

    // WhatsApp message templates: key => [label, text]. {নাম} and {প্রতিষ্ঠান} are filled per teacher.
    'wa_templates' => [
        'newbook' => ['নতুন বই', "আসসালামু আলাইকুম {নাম},\nEnglish Moja থেকে বলছি। আপনার শিক্ষার্থীদের জন্য আমাদের নতুন বই এসেছে:\n[বইয়ের নাম]\n\nসৌজন্য কপি বা অর্ডারের জন্য এই নম্বরে রিপ্লাই করুন।\nধন্যবাদ।"],
        'offer' => ['অফার', "আসসালামু আলাইকুম {নাম},\nEnglish Moja-তে এখন বিশেষ অফার চলছে:\n[অফারের বিবরণ]\n\nবিস্তারিত জানতে এই নম্বরে রিপ্লাই করুন।\nধন্যবাদ।"],
        'general' => ['সাধারণ বার্তা', "আসসালামু আলাইকুম {নাম},\n\n\nধন্যবাদ,\nEnglish Moja"],
    ],

    // slug => [label, group]
    'permissions' => [
        'calls.manage' => ['কল লগ দেখা ও লেখা', 'যোগাযোগ'],
        'whatsapp.send' => ['শিক্ষকদের WhatsApp বার্তা পাঠানো', 'যোগাযোগ'],
        'complaints.manage' => ['অভিযোগ যুক্ত ও সমাধান করা', 'যোগাযোগ'],

        'partners.create' => ['নতুন শিক্ষক ও লাইব্রেরি যুক্ত করা', 'পার্টনার'],
        'partners.update' => ['পার্টনারের তথ্য সম্পাদনা', 'পার্টনার'],
        'courtesy.manage' => ['সৌজন্য কপি পাঠানো ও অবস্থা পরিবর্তন', 'পার্টনার'],

        'intake.create' => ['অর্ডার রিসিভ করে অ্যাডমিনকে পাঠানো', 'অর্ডার'],
        'intake.process' => ['অর্ডার রিসিভ যাচাই, প্লেস বা বাতিল', 'অর্ডার'],
        'orders.view' => ['অর্ডার তালিকা, দাম, বকেয়া ও ইনভয়েস দেখা', 'অর্ডার'],
        'orders.create' => ['নতুন অর্ডার তৈরি (দর, ফ্রি কপি, ছাড়)', 'অর্ডার'],
        'orders.update' => ['অর্ডারের অবস্থা, পেমেন্ট ও কুরিয়ার আপডেট', 'অর্ডার'],

        'reports.view' => ['সব রিপোর্ট — সেল, বই, বকেয়া, সৌজন্য, এলাকা, টপ পার্টনার, স্টাফ', 'রিপোর্ট'],

        'books.manage' => ['বইয়ের তালিকা ও দাম পরিবর্তন', 'সেটিংস'],
        'stock.sync' => ['ওয়েবসাইট থেকে বই ও স্টক সিঙ্ক (ম্যানুয়াল বাটন)', 'সেটিংস'],
        'staff.manage' => ['স্টাফ যুক্ত, রোল দেওয়া ও নিষ্ক্রিয় করা', 'সেটিংস'],
        'roles.manage' => ['রোল তৈরি ও পারমিশন ঠিক করা', 'সেটিংস'],
        'activity.view' => ['অ্যাক্টিভিটি লগ দেখা', 'সেটিংস'],
    ],


    'divisions' => [
        'ঢাকা' => ['ঢাকা', 'গাজীপুর', 'নারায়ণগঞ্জ', 'নরসিংদী', 'মানিকগঞ্জ', 'মুন্সিগঞ্জ', 'রাজবাড়ী', 'শরীয়তপুর', 'টাঙ্গাইল', 'কিশোরগঞ্জ', 'ফরিদপুর', 'মাদারীপুর', 'গোপালগঞ্জ'],
        'চট্টগ্রাম' => ['চট্টগ্রাম', 'কক্সবাজার', 'বান্দরবান', 'রাঙ্গামাটি', 'খাগড়াছড়ি', 'ফেনী', 'নোয়াখালী', 'লক্ষ্মীপুর', 'কুমিল্লা', 'চাঁদপুর', 'ব্রাহ্মণবাড়িয়া'],
        'রাজশাহী' => ['রাজশাহী', 'চাঁপাইনবাবগঞ্জ', 'নাটোর', 'নওগাঁ', 'পাবনা', 'বগুড়া', 'সিরাজগঞ্জ', 'জয়পুরহাট'],
        'খুলনা' => ['খুলনা', 'বাগেরহাট', 'সাতক্ষীরা', 'যশোর', 'ঝিনাইদহ', 'মাগুরা', 'নড়াইল', 'কুষ্টিয়া', 'চুয়াডাঙ্গা', 'মেহেরপুর'],
        'বরিশাল' => ['বরিশাল', 'পটুয়াখালী', 'ভোলা', 'পিরোজপুর', 'বরগুনা', 'ঝালকাঠি'],
        'সিলেট' => ['সিলেট', 'মৌলভীবাজার', 'হবিগঞ্জ', 'সুনামগঞ্জ'],
        'রংপুর' => ['রংপুর', 'দিনাজপুর', 'কুড়িগ্রাম', 'গাইবান্ধা', 'নীলফামারী', 'পঞ্চগড়', 'ঠাকুরগাঁও', 'লালমনিরহাট'],
        'ময়মনসিংহ' => ['ময়মনসিংহ', 'জামালপুর', 'নেত্রকোণা', 'শেরপুর'],
    ],

    // Partner documents (trade licence, NID ...)
    'documents' => [
        'max_kb' => 5120,
        'mimes' => 'pdf,jpg,jpeg,png,webp,doc,docx',
    ],

    /*
    | Sidebar menu. "route" is the Laravel route name; a user sees an item
    | when they hold at least one of "perms" (empty = every signed-in user).
    | "count" names a badge computed in App\View\Composers\LayoutComposer.
    */
    'nav' => [
        ['group' => 'প্রতিদিনের কাজ', 'route' => 'home', 'label' => 'ওভারভিউ', 'icon' => 'home', 'perms' => []],
        ['group' => 'প্রতিদিনের কাজ', 'route' => 'calls.index', 'label' => 'কল লগ', 'icon' => 'phone', 'perms' => ['calls.manage']],
        ['group' => 'প্রতিদিনের কাজ', 'route' => 'intakes.index', 'label' => 'অর্ডার রিসিভ', 'icon' => 'inbox', 'perms' => ['intake.create', 'intake.process'], 'count' => 'intakes'],
        ['group' => 'প্রতিদিনের কাজ', 'route' => 'orders.create', 'label' => 'নতুন অর্ডার', 'icon' => 'cart', 'perms' => ['orders.create', 'courtesy.manage']],
        ['group' => 'প্রতিদিনের কাজ', 'route' => 'orders.index', 'label' => 'অর্ডার তালিকা', 'icon' => 'list', 'perms' => ['orders.view'], 'also' => ['orders.show', 'orders.invoice']],
        ['group' => 'পার্টনার', 'route' => 'teachers.index', 'label' => 'শিক্ষক তালিকা', 'icon' => 'users', 'perms' => [], 'also' => ['whatsapp.*']],
        ['group' => 'পার্টনার', 'route' => 'libraries.index', 'label' => 'লাইব্রেরি তালিকা', 'icon' => 'store', 'perms' => []],
        ['group' => 'পার্টনার', 'route' => 'courtesy.index', 'label' => 'সৌজন্য ট্র্যাকিং', 'icon' => 'gift', 'perms' => []],
        ['group' => 'পার্টনার', 'route' => 'complaints.index', 'label' => 'অভিযোগ', 'icon' => 'alert', 'perms' => ['complaints.manage'], 'count' => 'complaints'],
        ['group' => 'রিপোর্ট', 'route' => 'reports.sales', 'label' => 'মাসিক সেল', 'icon' => 'chart', 'perms' => ['reports.view']],
        ['group' => 'রিপোর্ট', 'route' => 'reports.books', 'label' => 'বই অনুযায়ী বিক্রি', 'icon' => 'book', 'perms' => ['reports.view']],
        ['group' => 'রিপোর্ট', 'route' => 'reports.dues', 'label' => 'পেমেন্ট ও বকেয়া', 'icon' => 'wallet', 'perms' => ['reports.view']],
        ['group' => 'রিপোর্ট', 'route' => 'reports.courtesy', 'label' => 'সৌজন্য বনাম অর্ডার', 'icon' => 'gift', 'perms' => ['reports.view']],
        ['group' => 'রিপোর্ট', 'route' => 'reports.geo', 'label' => 'বিভাগ ও জেলা', 'icon' => 'map', 'perms' => ['reports.view']],
        ['group' => 'রিপোর্ট', 'route' => 'reports.top', 'label' => 'টপ পার্টনার', 'icon' => 'trophy', 'perms' => ['reports.view']],
        ['group' => 'রিপোর্ট', 'route' => 'reports.staff', 'label' => 'স্টাফ কার্যক্রম', 'icon' => 'users', 'perms' => ['reports.view']],
        ['group' => 'রিপোর্ট', 'route' => 'reports.courier', 'label' => 'কুরিয়ার রিপোর্ট', 'icon' => 'truck', 'perms' => ['reports.view']],
        ['group' => 'সেটিংস', 'route' => 'books.index', 'label' => 'বই ও স্টক সিঙ্ক', 'icon' => 'book', 'perms' => ['books.manage', 'stock.sync']],
        ['group' => 'সেটিংস', 'route' => 'staff.index', 'label' => 'স্টাফ ও রোল', 'icon' => 'shield', 'perms' => ['staff.manage', 'roles.manage', 'activity.view']],
    ],

    // rows per page offered by the AJAX tables
    'per_page' => [10, 20, 50, 100],

    // Sender on the courier report / Steadfast bulk upload sheet.
    'courier' => [
        'contact_name' => 'English Moja',
        'contact_phone' => '01894539910',
    ],
];
