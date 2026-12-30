-- English Moja পার্টনার CRM — database change 2026-12-14: থানা / উপজেলা
-- Same as migration 2026_12_14_000001_create_upazilas. Run once on a database that
-- already has the earlier tables (or run `php artisan migrate` instead — not both).
-- Back up first. MySQL 8 / InnoDB, utf8mb4.

SET NAMES utf8mb4;

-- 1. New table
CREATE TABLE `upazilas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `district_id` bigint unsigned NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` smallint unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `upazilas_district_id_name_unique` (`district_id`,`name`),
  CONSTRAINT `upazilas_district_id_foreign` FOREIGN KEY (`district_id`) REFERENCES `districts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. upazila_id next to district_id (NULL for existing rows)
ALTER TABLE `partners`
  ADD COLUMN `upazila_id` bigint unsigned DEFAULT NULL AFTER `district_id`,
  ADD CONSTRAINT `partners_upazila_id_foreign` FOREIGN KEY (`upazila_id`) REFERENCES `upazilas` (`id`) ON DELETE SET NULL;
ALTER TABLE `orders`
  ADD COLUMN `upazila_id` bigint unsigned DEFAULT NULL AFTER `district_id`,
  ADD CONSTRAINT `orders_upazila_id_foreign` FOREIGN KEY (`upazila_id`) REFERENCES `upazilas` (`id`) ON DELETE SET NULL;
ALTER TABLE `courtesy_shipments`
  ADD COLUMN `upazila_id` bigint unsigned DEFAULT NULL AFTER `district_id`,
  ADD CONSTRAINT `courtesy_shipments_upazila_id_foreign` FOREIGN KEY (`upazila_id`) REFERENCES `upazilas` (`id`) ON DELETE SET NULL;

-- 3. The list (district looked up by name, so ids need not match)
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'আদাবর' AS n, 1 AS s
    UNION ALL SELECT 'উত্তরখান', 2
    UNION ALL SELECT 'উত্তরা পশ্চিম', 3
    UNION ALL SELECT 'উত্তরা পূর্ব', 4
    UNION ALL SELECT 'ওয়ারী', 5
    UNION ALL SELECT 'কদমতলী', 6
    UNION ALL SELECT 'কলাবাগান', 7
    UNION ALL SELECT 'কাফরুল', 8
    UNION ALL SELECT 'কামরাঙ্গীরচর', 9
    UNION ALL SELECT 'কেরাণীগঞ্জ', 10
    UNION ALL SELECT 'কোতোয়ালী', 11
    UNION ALL SELECT 'ক্যান্টনমেন্ট', 12
    UNION ALL SELECT 'খিলক্ষেত', 13
    UNION ALL SELECT 'খিলগাঁও', 14
    UNION ALL SELECT 'গুলশান', 15
    UNION ALL SELECT 'গেন্ডারিয়া', 16
    UNION ALL SELECT 'চকবাজার', 17
    UNION ALL SELECT 'ডেমরা', 18
    UNION ALL SELECT 'তুরাগ', 19
    UNION ALL SELECT 'তেজগাঁও', 20
    UNION ALL SELECT 'তেজগাঁও শিল্পাঞ্চল', 21
    UNION ALL SELECT 'দক্ষিণখান', 22
    UNION ALL SELECT 'দারুস সালাম', 23
    UNION ALL SELECT 'দোহার', 24
    UNION ALL SELECT 'ধানমন্ডি', 25
    UNION ALL SELECT 'ধামরাই', 26
    UNION ALL SELECT 'নবাবগঞ্জ', 27
    UNION ALL SELECT 'নিউমার্কেট', 28
    UNION ALL SELECT 'পল্টন', 29
    UNION ALL SELECT 'পল্লবী', 30
    UNION ALL SELECT 'বংশাল', 31
    UNION ALL SELECT 'বনানী', 32
    UNION ALL SELECT 'বাড্ডা', 33
    UNION ALL SELECT 'বিমানবন্দর', 34
    UNION ALL SELECT 'ভাটারা', 35
    UNION ALL SELECT 'ভাসানটেক', 36
    UNION ALL SELECT 'মতিঝিল', 37
    UNION ALL SELECT 'মিরপুর', 38
    UNION ALL SELECT 'মুগদা', 39
    UNION ALL SELECT 'মোহাম্মদপুর', 40
    UNION ALL SELECT 'যাত্রাবাড়ী', 41
    UNION ALL SELECT 'রমনা', 42
    UNION ALL SELECT 'রামপুরা', 43
    UNION ALL SELECT 'রূপনগর', 44
    UNION ALL SELECT 'লালবাগ', 45
    UNION ALL SELECT 'শাহ আলী', 46
    UNION ALL SELECT 'শাহজাহানপুর', 47
    UNION ALL SELECT 'শাহবাগ', 48
    UNION ALL SELECT 'শেরেবাংলা নগর', 49
    UNION ALL SELECT 'শ্যামপুর', 50
    UNION ALL SELECT 'সবুজবাগ', 51
    UNION ALL SELECT 'সাভার', 52
    UNION ALL SELECT 'সূত্রাপুর', 53
    UNION ALL SELECT 'হাজারীবাগ', 54
    UNION ALL SELECT 'হাতিরঝিল', 55
  ) u WHERE d.`name` = 'ঢাকা';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'কাপাসিয়া' AS n, 1 AS s
    UNION ALL SELECT 'কালিয়াকৈর', 2
    UNION ALL SELECT 'কালীগঞ্জ', 3
    UNION ALL SELECT 'কাশিমপুর', 4
    UNION ALL SELECT 'কোনাবাড়ী', 5
    UNION ALL SELECT 'গাছা', 6
    UNION ALL SELECT 'গাজীপুর সদর', 7
    UNION ALL SELECT 'টঙ্গী পশ্চিম', 8
    UNION ALL SELECT 'টঙ্গী পূর্ব', 9
    UNION ALL SELECT 'পূবাইল', 10
    UNION ALL SELECT 'বাসন', 11
    UNION ALL SELECT 'শ্রীপুর', 12
  ) u WHERE d.`name` = 'গাজীপুর';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'আড়াইহাজার' AS n, 1 AS s
    UNION ALL SELECT 'নারায়নগঞ্জ সদর', 2
    UNION ALL SELECT 'বন্দর', 3
    UNION ALL SELECT 'রূপগঞ্জ', 4
    UNION ALL SELECT 'সোনারগাঁ', 5
  ) u WHERE d.`name` = 'নারায়ণগঞ্জ';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'নরসিংদী সদর' AS n, 1 AS s
    UNION ALL SELECT 'পলাশ', 2
    UNION ALL SELECT 'বেলাবো', 3
    UNION ALL SELECT 'মনোহরদী', 4
    UNION ALL SELECT 'রায়পুরা', 5
    UNION ALL SELECT 'শিবপুর', 6
  ) u WHERE d.`name` = 'নরসিংদী';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'ঘিওর' AS n, 1 AS s
    UNION ALL SELECT 'দৌলতপুর', 2
    UNION ALL SELECT 'মানিকগঞ্জ সদর', 3
    UNION ALL SELECT 'শিবালয়', 4
    UNION ALL SELECT 'সাটুরিয়া', 5
    UNION ALL SELECT 'সিংগাইর', 6
    UNION ALL SELECT 'হরিরামপুর', 7
  ) u WHERE d.`name` = 'মানিকগঞ্জ';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'গজারিয়া' AS n, 1 AS s
    UNION ALL SELECT 'টংগীবাড়ি', 2
    UNION ALL SELECT 'মুন্সিগঞ্জ সদর', 3
    UNION ALL SELECT 'লৌহজং', 4
    UNION ALL SELECT 'শ্রীনগর', 5
    UNION ALL SELECT 'সিরাজদিখান', 6
  ) u WHERE d.`name` = 'মুন্সিগঞ্জ';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'কালুখালী' AS n, 1 AS s
    UNION ALL SELECT 'গোয়ালন্দ', 2
    UNION ALL SELECT 'পাংশা', 3
    UNION ALL SELECT 'বালিয়াকান্দি', 4
    UNION ALL SELECT 'রাজবাড়ী সদর', 5
  ) u WHERE d.`name` = 'রাজবাড়ী';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'গোসাইরহাট' AS n, 1 AS s
    UNION ALL SELECT 'জাজিরা', 2
    UNION ALL SELECT 'ডামুড্যা', 3
    UNION ALL SELECT 'নড়িয়া', 4
    UNION ALL SELECT 'ভেদরগঞ্জ', 5
    UNION ALL SELECT 'শরিয়তপুর সদর', 6
  ) u WHERE d.`name` = 'শরীয়তপুর';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'কালিহাতী' AS n, 1 AS s
    UNION ALL SELECT 'গোপালপুর', 2
    UNION ALL SELECT 'ঘাটাইল', 3
    UNION ALL SELECT 'টাঙ্গাইল সদর', 4
    UNION ALL SELECT 'দেলদুয়ার', 5
    UNION ALL SELECT 'ধনবাড়ী', 6
    UNION ALL SELECT 'নাগরপুর', 7
    UNION ALL SELECT 'বাসাইল', 8
    UNION ALL SELECT 'ভুয়াপুর', 9
    UNION ALL SELECT 'মধুপুর', 10
    UNION ALL SELECT 'মির্জাপুর', 11
    UNION ALL SELECT 'সখিপুর', 12
  ) u WHERE d.`name` = 'টাঙ্গাইল';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'অষ্টগ্রাম' AS n, 1 AS s
    UNION ALL SELECT 'ইটনা', 2
    UNION ALL SELECT 'কটিয়াদী', 3
    UNION ALL SELECT 'করিমগঞ্জ', 4
    UNION ALL SELECT 'কিশোরগঞ্জ সদর', 5
    UNION ALL SELECT 'কুলিয়ারচর', 6
    UNION ALL SELECT 'তাড়াইল', 7
    UNION ALL SELECT 'নিকলী', 8
    UNION ALL SELECT 'পাকুন্দিয়া', 9
    UNION ALL SELECT 'বাজিতপুর', 10
    UNION ALL SELECT 'ভৈরব', 11
    UNION ALL SELECT 'মিঠামইন', 12
    UNION ALL SELECT 'হোসেনপুর', 13
  ) u WHERE d.`name` = 'কিশোরগঞ্জ';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'আলফাডাঙ্গা' AS n, 1 AS s
    UNION ALL SELECT 'চরভদ্রাসন', 2
    UNION ALL SELECT 'নগরকান্দা', 3
    UNION ALL SELECT 'ফরিদপুর সদর', 4
    UNION ALL SELECT 'বোয়ালমারী', 5
    UNION ALL SELECT 'ভাঙ্গা', 6
    UNION ALL SELECT 'মধুখালী', 7
    UNION ALL SELECT 'সদরপুর', 8
    UNION ALL SELECT 'সালথা', 9
  ) u WHERE d.`name` = 'ফরিদপুর';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'কালকিনি' AS n, 1 AS s
    UNION ALL SELECT 'ডাসার', 2
    UNION ALL SELECT 'মাদারীপুর সদর', 3
    UNION ALL SELECT 'রাজৈর', 4
    UNION ALL SELECT 'শিবচর', 5
  ) u WHERE d.`name` = 'মাদারীপুর';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'কাশিয়ানী' AS n, 1 AS s
    UNION ALL SELECT 'কোটালীপাড়া', 2
    UNION ALL SELECT 'গোপালগঞ্জ সদর', 3
    UNION ALL SELECT 'টুংগীপাড়া', 4
    UNION ALL SELECT 'মুকসুদপুর', 5
  ) u WHERE d.`name` = 'গোপালগঞ্জ';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'আকবর শাহ' AS n, 1 AS s
    UNION ALL SELECT 'আনোয়ারা', 2
    UNION ALL SELECT 'ইপিজেড', 3
    UNION ALL SELECT 'কর্ণফুলী', 4
    UNION ALL SELECT 'কোতোয়ালী', 5
    UNION ALL SELECT 'খুলশী', 6
    UNION ALL SELECT 'চকবাজার', 7
    UNION ALL SELECT 'চন্দনাইশ', 8
    UNION ALL SELECT 'চান্দগাঁও', 9
    UNION ALL SELECT 'ডবলমুরিং', 10
    UNION ALL SELECT 'পটিয়া', 11
    UNION ALL SELECT 'পতেঙ্গা', 12
    UNION ALL SELECT 'পাঁচলাইশ', 13
    UNION ALL SELECT 'পাহাড়তলী', 14
    UNION ALL SELECT 'ফটিকছড়ি', 15
    UNION ALL SELECT 'বন্দর', 16
    UNION ALL SELECT 'বাঁশখালী', 17
    UNION ALL SELECT 'বাকলিয়া', 18
    UNION ALL SELECT 'বায়েজিদ বোস্তামী', 19
    UNION ALL SELECT 'বোয়ালখালী', 20
    UNION ALL SELECT 'মীরসরাই', 21
    UNION ALL SELECT 'রাউজান', 22
    UNION ALL SELECT 'রাঙ্গুনিয়া', 23
    UNION ALL SELECT 'লোহাগাড়া', 24
    UNION ALL SELECT 'সদরঘাট', 25
    UNION ALL SELECT 'সন্দ্বীপ', 26
    UNION ALL SELECT 'সাতকানিয়া', 27
    UNION ALL SELECT 'সীতাকুন্ড', 28
    UNION ALL SELECT 'হাটহাজারী', 29
    UNION ALL SELECT 'হালিশহর', 30
  ) u WHERE d.`name` = 'চট্টগ্রাম';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'ঈদগাঁও' AS n, 1 AS s
    UNION ALL SELECT 'উখিয়া', 2
    UNION ALL SELECT 'কক্সবাজার সদর', 3
    UNION ALL SELECT 'কুতুবদিয়া', 4
    UNION ALL SELECT 'চকরিয়া', 5
    UNION ALL SELECT 'টেকনাফ', 6
    UNION ALL SELECT 'পেকুয়া', 7
    UNION ALL SELECT 'মহেশখালী', 8
    UNION ALL SELECT 'রামু', 9
  ) u WHERE d.`name` = 'কক্সবাজার';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'আলীকদম' AS n, 1 AS s
    UNION ALL SELECT 'থানচি', 2
    UNION ALL SELECT 'নাইক্ষ্যংছড়ি', 3
    UNION ALL SELECT 'বান্দরবান সদর', 4
    UNION ALL SELECT 'রুমা', 5
    UNION ALL SELECT 'রোয়াংছড়ি', 6
    UNION ALL SELECT 'লামা', 7
  ) u WHERE d.`name` = 'বান্দরবান';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'কাউখালী' AS n, 1 AS s
    UNION ALL SELECT 'কাপ্তাই', 2
    UNION ALL SELECT 'জুরাছড়ি', 3
    UNION ALL SELECT 'নানিয়ারচর', 4
    UNION ALL SELECT 'বরকল', 5
    UNION ALL SELECT 'বাঘাইছড়ি', 6
    UNION ALL SELECT 'বিলাইছড়ি', 7
    UNION ALL SELECT 'রাঙ্গামাটি সদর', 8
    UNION ALL SELECT 'রাজস্থলী', 9
    UNION ALL SELECT 'লংগদু', 10
  ) u WHERE d.`name` = 'রাঙ্গামাটি';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'খাগড়াছড়ি সদর' AS n, 1 AS s
    UNION ALL SELECT 'গুইমারা', 2
    UNION ALL SELECT 'দিঘীনালা', 3
    UNION ALL SELECT 'পানছড়ি', 4
    UNION ALL SELECT 'মহালছড়ি', 5
    UNION ALL SELECT 'মাটিরাঙ্গা', 6
    UNION ALL SELECT 'মানিকছড়ি', 7
    UNION ALL SELECT 'রামগড়', 8
    UNION ALL SELECT 'লক্ষীছড়ি', 9
  ) u WHERE d.`name` = 'খাগড়াছড়ি';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'ছাগলনাইয়া' AS n, 1 AS s
    UNION ALL SELECT 'দাগনভূঞা', 2
    UNION ALL SELECT 'পরশুরাম', 3
    UNION ALL SELECT 'ফুলগাজী', 4
    UNION ALL SELECT 'ফেনী সদর', 5
    UNION ALL SELECT 'সোনাগাজী', 6
  ) u WHERE d.`name` = 'ফেনী';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'কবিরহাট' AS n, 1 AS s
    UNION ALL SELECT 'কোম্পানীগঞ্জ', 2
    UNION ALL SELECT 'চাটখিল', 3
    UNION ALL SELECT 'নোয়াখালী সদর', 4
    UNION ALL SELECT 'বেগমগঞ্জ', 5
    UNION ALL SELECT 'সুবর্ণচর', 6
    UNION ALL SELECT 'সেনবাগ', 7
    UNION ALL SELECT 'সোনাইমুড়ী', 8
    UNION ALL SELECT 'হাতিয়া', 9
  ) u WHERE d.`name` = 'নোয়াখালী';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'কমলনগর' AS n, 1 AS s
    UNION ALL SELECT 'রামগঞ্জ', 2
    UNION ALL SELECT 'রামগতি', 3
    UNION ALL SELECT 'রায়পুর', 4
    UNION ALL SELECT 'লক্ষ্মীপুর সদর', 5
  ) u WHERE d.`name` = 'লক্ষ্মীপুর';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'কুমিল্লা আদর্শ সদর' AS n, 1 AS s
    UNION ALL SELECT 'চান্দিনা', 2
    UNION ALL SELECT 'চৌদ্দগ্রাম', 3
    UNION ALL SELECT 'তিতাস', 4
    UNION ALL SELECT 'দাউদকান্দি', 5
    UNION ALL SELECT 'দেবিদ্বার', 6
    UNION ALL SELECT 'নাঙ্গলকোট', 7
    UNION ALL SELECT 'বরুড়া', 8
    UNION ALL SELECT 'বুড়িচং', 9
    UNION ALL SELECT 'ব্রাহ্মণপাড়া', 10
    UNION ALL SELECT 'মনোহরগঞ্জ', 11
    UNION ALL SELECT 'মুরাদনগর', 12
    UNION ALL SELECT 'মেঘনা', 13
    UNION ALL SELECT 'লাকসাম', 14
    UNION ALL SELECT 'লালমাই', 15
    UNION ALL SELECT 'সদর দক্ষিণ', 16
    UNION ALL SELECT 'হোমনা', 17
  ) u WHERE d.`name` = 'কুমিল্লা';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'কচুয়া' AS n, 1 AS s
    UNION ALL SELECT 'চাঁদপুর সদর', 2
    UNION ALL SELECT 'ফরিদগঞ্জ', 3
    UNION ALL SELECT 'মতলব উত্তর', 4
    UNION ALL SELECT 'মতলব দক্ষিণ', 5
    UNION ALL SELECT 'শাহরাস্তি', 6
    UNION ALL SELECT 'হাইমচর', 7
    UNION ALL SELECT 'হাজীগঞ্জ', 8
  ) u WHERE d.`name` = 'চাঁদপুর';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'আখাউড়া' AS n, 1 AS s
    UNION ALL SELECT 'আশুগঞ্জ', 2
    UNION ALL SELECT 'কসবা', 3
    UNION ALL SELECT 'নবীনগর', 4
    UNION ALL SELECT 'নাসিরনগর', 5
    UNION ALL SELECT 'বাঞ্ছারামপুর', 6
    UNION ALL SELECT 'বিজয়নগর', 7
    UNION ALL SELECT 'ব্রাহ্মণবাড়িয়া সদর', 8
    UNION ALL SELECT 'সরাইল', 9
  ) u WHERE d.`name` = 'ব্রাহ্মণবাড়িয়া';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'এয়ারপোর্ট' AS n, 1 AS s
    UNION ALL SELECT 'কর্ণহার', 2
    UNION ALL SELECT 'কাটাখালী', 3
    UNION ALL SELECT 'কাশিয়াডাঙ্গা', 4
    UNION ALL SELECT 'গোদাগাড়ী', 5
    UNION ALL SELECT 'চন্দ্রিমা', 6
    UNION ALL SELECT 'চারঘাট', 7
    UNION ALL SELECT 'তানোর', 8
    UNION ALL SELECT 'দামকুড়া', 9
    UNION ALL SELECT 'দুর্গাপুর', 10
    UNION ALL SELECT 'পবা', 11
    UNION ALL SELECT 'পুঠিয়া', 12
    UNION ALL SELECT 'বাগমারা', 13
    UNION ALL SELECT 'বাঘা', 14
    UNION ALL SELECT 'বেলপুকুর', 15
    UNION ALL SELECT 'বোয়ালিয়া', 16
    UNION ALL SELECT 'মতিহার', 17
    UNION ALL SELECT 'মোহনপুর', 18
    UNION ALL SELECT 'রাজপাড়া', 19
    UNION ALL SELECT 'শাহ মখদুম', 20
  ) u WHERE d.`name` = 'রাজশাহী';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'গোমস্তাপুর' AS n, 1 AS s
    UNION ALL SELECT 'চাঁপাইনবাবগঞ্জ সদর', 2
    UNION ALL SELECT 'নাচোল', 3
    UNION ALL SELECT 'ভোলাহাট', 4
    UNION ALL SELECT 'শিবগঞ্জ', 5
  ) u WHERE d.`name` = 'চাঁপাইনবাবগঞ্জ';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'গুরুদাসপুর' AS n, 1 AS s
    UNION ALL SELECT 'নলডাঙ্গা', 2
    UNION ALL SELECT 'নাটোর সদর', 3
    UNION ALL SELECT 'বড়াইগ্রাম', 4
    UNION ALL SELECT 'বাগাতিপাড়া', 5
    UNION ALL SELECT 'লালপুর', 6
    UNION ALL SELECT 'সিংড়া', 7
  ) u WHERE d.`name` = 'নাটোর';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'আত্রাই' AS n, 1 AS s
    UNION ALL SELECT 'ধামইরহাট', 2
    UNION ALL SELECT 'নওগাঁ সদর', 3
    UNION ALL SELECT 'নিয়ামতপুর', 4
    UNION ALL SELECT 'পত্নিতলা', 5
    UNION ALL SELECT 'পোরশা', 6
    UNION ALL SELECT 'বদলগাছী', 7
    UNION ALL SELECT 'মহাদেবপুর', 8
    UNION ALL SELECT 'মান্দা', 9
    UNION ALL SELECT 'রাণীনগর', 10
    UNION ALL SELECT 'সাপাহার', 11
  ) u WHERE d.`name` = 'নওগাঁ';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'আটঘরিয়া' AS n, 1 AS s
    UNION ALL SELECT 'ঈশ্বরদী', 2
    UNION ALL SELECT 'চাটমোহর', 3
    UNION ALL SELECT 'পাবনা সদর', 4
    UNION ALL SELECT 'ফরিদপুর', 5
    UNION ALL SELECT 'বেড়া', 6
    UNION ALL SELECT 'ভাঙ্গুড়া', 7
    UNION ALL SELECT 'সাঁথিয়া', 8
    UNION ALL SELECT 'সুজানগর', 9
  ) u WHERE d.`name` = 'পাবনা';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'আদমদিঘি' AS n, 1 AS s
    UNION ALL SELECT 'কাহালু', 2
    UNION ALL SELECT 'গাবতলী', 3
    UNION ALL SELECT 'দুপচাচিঁয়া', 4
    UNION ALL SELECT 'ধুনট', 5
    UNION ALL SELECT 'নন্দিগ্রাম', 6
    UNION ALL SELECT 'বগুড়া সদর', 7
    UNION ALL SELECT 'শাজাহানপুর', 8
    UNION ALL SELECT 'শিবগঞ্জ', 9
    UNION ALL SELECT 'শেরপুর', 10
    UNION ALL SELECT 'সারিয়াকান্দি', 11
    UNION ALL SELECT 'সোনাতলা', 12
  ) u WHERE d.`name` = 'বগুড়া';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'উল্লাপাড়া' AS n, 1 AS s
    UNION ALL SELECT 'কাজীপুর', 2
    UNION ALL SELECT 'কামারখন্দ', 3
    UNION ALL SELECT 'চৌহালি', 4
    UNION ALL SELECT 'তাড়াশ', 5
    UNION ALL SELECT 'বেলকুচি', 6
    UNION ALL SELECT 'রায়গঞ্জ', 7
    UNION ALL SELECT 'শাহজাদপুর', 8
    UNION ALL SELECT 'সিরাজগঞ্জ সদর', 9
  ) u WHERE d.`name` = 'সিরাজগঞ্জ';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'আক্কেলপুর' AS n, 1 AS s
    UNION ALL SELECT 'কালাই', 2
    UNION ALL SELECT 'ক্ষেতলাল', 3
    UNION ALL SELECT 'জয়পুরহাট সদর', 4
    UNION ALL SELECT 'পাঁচবিবি', 5
  ) u WHERE d.`name` = 'জয়পুরহাট';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'আড়ংঘাটা' AS n, 1 AS s
    UNION ALL SELECT 'কয়রা', 2
    UNION ALL SELECT 'খানজাহান আলী', 3
    UNION ALL SELECT 'খালিশপুর', 4
    UNION ALL SELECT 'খুলনা সদর', 5
    UNION ALL SELECT 'ডুমুরিয়া', 6
    UNION ALL SELECT 'তেরখাদা', 7
    UNION ALL SELECT 'দাকোপ', 8
    UNION ALL SELECT 'দিঘলিয়া', 9
    UNION ALL SELECT 'দৌলতপুর', 10
    UNION ALL SELECT 'পাইকগাছা', 11
    UNION ALL SELECT 'ফুলতলা', 12
    UNION ALL SELECT 'বটিয়াঘাটা', 13
    UNION ALL SELECT 'রূপসা', 14
    UNION ALL SELECT 'লবণচরা', 15
    UNION ALL SELECT 'সোনাডাঙ্গা', 16
    UNION ALL SELECT 'হরিণটানা', 17
  ) u WHERE d.`name` = 'খুলনা';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'কচুয়া' AS n, 1 AS s
    UNION ALL SELECT 'চিতলমারী', 2
    UNION ALL SELECT 'ফকিরহাট', 3
    UNION ALL SELECT 'বাগেরহাট সদর', 4
    UNION ALL SELECT 'মোংলা', 5
    UNION ALL SELECT 'মোড়েলগঞ্জ', 6
    UNION ALL SELECT 'মোল্লাহাট', 7
    UNION ALL SELECT 'রামপাল', 8
    UNION ALL SELECT 'শরণখোলা', 9
  ) u WHERE d.`name` = 'বাগেরহাট';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'আশাশুনি' AS n, 1 AS s
    UNION ALL SELECT 'কলারোয়া', 2
    UNION ALL SELECT 'কালিগঞ্জ', 3
    UNION ALL SELECT 'তালা', 4
    UNION ALL SELECT 'দেবহাটা', 5
    UNION ALL SELECT 'শ্যামনগর', 6
    UNION ALL SELECT 'সাতক্ষীরা সদর', 7
  ) u WHERE d.`name` = 'সাতক্ষীরা';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'অভয়নগর' AS n, 1 AS s
    UNION ALL SELECT 'কেশবপুর', 2
    UNION ALL SELECT 'চৌগাছা', 3
    UNION ALL SELECT 'ঝিকরগাছা', 4
    UNION ALL SELECT 'বাঘারপাড়া', 5
    UNION ALL SELECT 'মণিরামপুর', 6
    UNION ALL SELECT 'যশোর সদর', 7
    UNION ALL SELECT 'শার্শা', 8
  ) u WHERE d.`name` = 'যশোর';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'কালীগঞ্জ' AS n, 1 AS s
    UNION ALL SELECT 'কোটচাঁদপুর', 2
    UNION ALL SELECT 'ঝিনাইদহ সদর', 3
    UNION ALL SELECT 'মহেশপুর', 4
    UNION ALL SELECT 'শৈলকুপা', 5
    UNION ALL SELECT 'হরিণাকুন্ডু', 6
  ) u WHERE d.`name` = 'ঝিনাইদহ';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'মহম্মদপুর' AS n, 1 AS s
    UNION ALL SELECT 'মাগুরা সদর', 2
    UNION ALL SELECT 'শালিখা', 3
    UNION ALL SELECT 'শ্রীপুর', 4
  ) u WHERE d.`name` = 'মাগুরা';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'কালিয়া' AS n, 1 AS s
    UNION ALL SELECT 'নড়াইল সদর', 2
    UNION ALL SELECT 'লোহাগড়া', 3
  ) u WHERE d.`name` = 'নড়াইল';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'কুমারখালী' AS n, 1 AS s
    UNION ALL SELECT 'কুষ্টিয়া সদর', 2
    UNION ALL SELECT 'খোকসা', 3
    UNION ALL SELECT 'দৌলতপুর', 4
    UNION ALL SELECT 'ভেড়ামারা', 5
    UNION ALL SELECT 'মিরপুর', 6
  ) u WHERE d.`name` = 'কুষ্টিয়া';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'আলমডাঙ্গা' AS n, 1 AS s
    UNION ALL SELECT 'চুয়াডাঙ্গা সদর', 2
    UNION ALL SELECT 'জীবননগর', 3
    UNION ALL SELECT 'দামুড়হুদা', 4
  ) u WHERE d.`name` = 'চুয়াডাঙ্গা';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'গাংনী' AS n, 1 AS s
    UNION ALL SELECT 'মুজিবনগর', 2
    UNION ALL SELECT 'মেহেরপুর সদর', 3
  ) u WHERE d.`name` = 'মেহেরপুর';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'আগৈলঝাড়া' AS n, 1 AS s
    UNION ALL SELECT 'উজিরপুর', 2
    UNION ALL SELECT 'এয়ারপোর্ট', 3
    UNION ALL SELECT 'কাউনিয়া', 4
    UNION ALL SELECT 'গৌরনদী', 5
    UNION ALL SELECT 'বন্দর', 6
    UNION ALL SELECT 'বরিশাল কোতোয়ালী', 7
    UNION ALL SELECT 'বরিশাল সদর', 8
    UNION ALL SELECT 'বাকেরগঞ্জ', 9
    UNION ALL SELECT 'বানারীপাড়া', 10
    UNION ALL SELECT 'বাবুগঞ্জ', 11
    UNION ALL SELECT 'মুলাদী', 12
    UNION ALL SELECT 'মেহেন্দিগঞ্জ', 13
    UNION ALL SELECT 'হিজলা', 14
  ) u WHERE d.`name` = 'বরিশাল';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'কলাপাড়া' AS n, 1 AS s
    UNION ALL SELECT 'গলাচিপা', 2
    UNION ALL SELECT 'দশমিনা', 3
    UNION ALL SELECT 'দুমকি', 4
    UNION ALL SELECT 'পটুয়াখালী সদর', 5
    UNION ALL SELECT 'বাউফল', 6
    UNION ALL SELECT 'মির্জাগঞ্জ', 7
    UNION ALL SELECT 'রাঙ্গাবালী', 8
  ) u WHERE d.`name` = 'পটুয়াখালী';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'চরফ্যাশন' AS n, 1 AS s
    UNION ALL SELECT 'তজুমদ্দিন', 2
    UNION ALL SELECT 'দৌলতখান', 3
    UNION ALL SELECT 'বোরহান উদ্দিন', 4
    UNION ALL SELECT 'ভোলা সদর', 5
    UNION ALL SELECT 'মনপুরা', 6
    UNION ALL SELECT 'লালমোহন', 7
  ) u WHERE d.`name` = 'ভোলা';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'ইন্দুরকানী' AS n, 1 AS s
    UNION ALL SELECT 'কাউখালী', 2
    UNION ALL SELECT 'নাজিরপুর', 3
    UNION ALL SELECT 'নেছারাবাদ', 4
    UNION ALL SELECT 'পিরোজপুর সদর', 5
    UNION ALL SELECT 'ভান্ডারিয়া', 6
    UNION ALL SELECT 'মঠবাড়ীয়া', 7
  ) u WHERE d.`name` = 'পিরোজপুর';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'আমতলী' AS n, 1 AS s
    UNION ALL SELECT 'তালতলি', 2
    UNION ALL SELECT 'পাথরঘাটা', 3
    UNION ALL SELECT 'বরগুনা সদর', 4
    UNION ALL SELECT 'বামনা', 5
    UNION ALL SELECT 'বেতাগী', 6
  ) u WHERE d.`name` = 'বরগুনা';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'কাঠালিয়া' AS n, 1 AS s
    UNION ALL SELECT 'ঝালকাঠি সদর', 2
    UNION ALL SELECT 'নলছিটি', 3
    UNION ALL SELECT 'রাজাপুর', 4
  ) u WHERE d.`name` = 'ঝালকাঠি';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'এয়ারপোর্ট' AS n, 1 AS s
    UNION ALL SELECT 'ওসমানী নগর', 2
    UNION ALL SELECT 'কানাইঘাট', 3
    UNION ALL SELECT 'কোম্পানীগঞ্জ', 4
    UNION ALL SELECT 'গোয়াইনঘাট', 5
    UNION ALL SELECT 'গোলাপগঞ্জ', 6
    UNION ALL SELECT 'জকিগঞ্জ', 7
    UNION ALL SELECT 'জালালাবাদ', 8
    UNION ALL SELECT 'জৈন্তাপুর', 9
    UNION ALL SELECT 'দক্ষিণ সুরমা', 10
    UNION ALL SELECT 'ফেঞ্চুগঞ্জ', 11
    UNION ALL SELECT 'বালাগঞ্জ', 12
    UNION ALL SELECT 'বিয়ানীবাজার', 13
    UNION ALL SELECT 'বিশ্বনাথ', 14
    UNION ALL SELECT 'মোগলাবাজার', 15
    UNION ALL SELECT 'শাহপরাণ', 16
    UNION ALL SELECT 'সিলেট কোতোয়ালী', 17
    UNION ALL SELECT 'সিলেট সদর', 18
  ) u WHERE d.`name` = 'সিলেট';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'কমলগঞ্জ' AS n, 1 AS s
    UNION ALL SELECT 'কুলাউড়া', 2
    UNION ALL SELECT 'জুড়ী', 3
    UNION ALL SELECT 'বড়লেখা', 4
    UNION ALL SELECT 'মৌলভীবাজার সদর', 5
    UNION ALL SELECT 'রাজনগর', 6
    UNION ALL SELECT 'শ্রীমঙ্গল', 7
  ) u WHERE d.`name` = 'মৌলভীবাজার';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'আজমিরীগঞ্জ' AS n, 1 AS s
    UNION ALL SELECT 'চুনারুঘাট', 2
    UNION ALL SELECT 'নবীগঞ্জ', 3
    UNION ALL SELECT 'বানিয়াচং', 4
    UNION ALL SELECT 'বাহুবল', 5
    UNION ALL SELECT 'মাধবপুর', 6
    UNION ALL SELECT 'লাখাই', 7
    UNION ALL SELECT 'শায়েস্তাগঞ্জ', 8
    UNION ALL SELECT 'হবিগঞ্জ সদর', 9
  ) u WHERE d.`name` = 'হবিগঞ্জ';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'ছাতক' AS n, 1 AS s
    UNION ALL SELECT 'জগন্নাথপুর', 2
    UNION ALL SELECT 'জামালগঞ্জ', 3
    UNION ALL SELECT 'তাহিরপুর', 4
    UNION ALL SELECT 'দিরাই', 5
    UNION ALL SELECT 'দোয়ারাবাজার', 6
    UNION ALL SELECT 'ধর্মপাশা', 7
    UNION ALL SELECT 'বিশ্বম্ভরপুর', 8
    UNION ALL SELECT 'মধ্যনগর', 9
    UNION ALL SELECT 'শান্তিগঞ্জ', 10
    UNION ALL SELECT 'শাল্লা', 11
    UNION ALL SELECT 'সুনামগঞ্জ সদর', 12
  ) u WHERE d.`name` = 'সুনামগঞ্জ';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'কাউনিয়া' AS n, 1 AS s
    UNION ALL SELECT 'গংগাচড়া', 2
    UNION ALL SELECT 'তাজহাট', 3
    UNION ALL SELECT 'তারাগঞ্জ', 4
    UNION ALL SELECT 'পরশুরাম', 5
    UNION ALL SELECT 'পীরগঞ্জ', 6
    UNION ALL SELECT 'পীরগাছা', 7
    UNION ALL SELECT 'বদরগঞ্জ', 8
    UNION ALL SELECT 'মাহিগঞ্জ', 9
    UNION ALL SELECT 'মিঠাপুকুর', 10
    UNION ALL SELECT 'রংপুর কোতোয়ালী', 11
    UNION ALL SELECT 'রংপুর সদর', 12
    UNION ALL SELECT 'হাজিরহাট', 13
    UNION ALL SELECT 'হারাগাছ', 14
  ) u WHERE d.`name` = 'রংপুর';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'কাহারোল' AS n, 1 AS s
    UNION ALL SELECT 'খানসামা', 2
    UNION ALL SELECT 'ঘোড়াঘাট', 3
    UNION ALL SELECT 'চিরিরবন্দর', 4
    UNION ALL SELECT 'দিনাজপুর সদর', 5
    UNION ALL SELECT 'নবাবগঞ্জ', 6
    UNION ALL SELECT 'পার্বতীপুর', 7
    UNION ALL SELECT 'ফুলবাড়ী', 8
    UNION ALL SELECT 'বিরল', 9
    UNION ALL SELECT 'বিরামপুর', 10
    UNION ALL SELECT 'বীরগঞ্জ', 11
    UNION ALL SELECT 'বোচাগঞ্জ', 12
    UNION ALL SELECT 'হাকিমপুর', 13
  ) u WHERE d.`name` = 'দিনাজপুর';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'উলিপুর' AS n, 1 AS s
    UNION ALL SELECT 'কুড়িগ্রাম সদর', 2
    UNION ALL SELECT 'চর রাজিবপুর', 3
    UNION ALL SELECT 'চিলমারী', 4
    UNION ALL SELECT 'নাগেশ্বরী', 5
    UNION ALL SELECT 'ফুলবাড়ী', 6
    UNION ALL SELECT 'ভুরুঙ্গামারী', 7
    UNION ALL SELECT 'রাজারহাট', 8
    UNION ALL SELECT 'রৌমারী', 9
  ) u WHERE d.`name` = 'কুড়িগ্রাম';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'গাইবান্ধা সদর' AS n, 1 AS s
    UNION ALL SELECT 'গোবিন্দগঞ্জ', 2
    UNION ALL SELECT 'পলাশবাড়ী', 3
    UNION ALL SELECT 'ফুলছড়ি', 4
    UNION ALL SELECT 'সাঘাটা', 5
    UNION ALL SELECT 'সাদুল্লাপুর', 6
    UNION ALL SELECT 'সুন্দরগঞ্জ', 7
  ) u WHERE d.`name` = 'গাইবান্ধা';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'কিশোরগঞ্জ' AS n, 1 AS s
    UNION ALL SELECT 'জলঢাকা', 2
    UNION ALL SELECT 'ডিমলা', 3
    UNION ALL SELECT 'ডোমার', 4
    UNION ALL SELECT 'নীলফামারী সদর', 5
    UNION ALL SELECT 'সৈয়দপুর', 6
  ) u WHERE d.`name` = 'নীলফামারী';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'আটোয়ারী' AS n, 1 AS s
    UNION ALL SELECT 'তেতুলিয়া', 2
    UNION ALL SELECT 'দেবীগঞ্জ', 3
    UNION ALL SELECT 'পঞ্চগড় সদর', 4
    UNION ALL SELECT 'বোদা', 5
  ) u WHERE d.`name` = 'পঞ্চগড়';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'ঠাকুরগাঁও সদর' AS n, 1 AS s
    UNION ALL SELECT 'পীরগঞ্জ', 2
    UNION ALL SELECT 'বালিয়াডাঙ্গী', 3
    UNION ALL SELECT 'রাণীশংকৈল', 4
    UNION ALL SELECT 'হরিপুর', 5
  ) u WHERE d.`name` = 'ঠাকুরগাঁও';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'আদিতমারী' AS n, 1 AS s
    UNION ALL SELECT 'কালীগঞ্জ', 2
    UNION ALL SELECT 'পাটগ্রাম', 3
    UNION ALL SELECT 'লালমনিরহাট সদর', 4
    UNION ALL SELECT 'হাতীবান্ধা', 5
  ) u WHERE d.`name` = 'লালমনিরহাট';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'ঈশ্বরগঞ্জ' AS n, 1 AS s
    UNION ALL SELECT 'গফরগাঁও', 2
    UNION ALL SELECT 'গৌরীপুর', 3
    UNION ALL SELECT 'তারাকান্দা', 4
    UNION ALL SELECT 'ত্রিশাল', 5
    UNION ALL SELECT 'ধোবাউড়া', 6
    UNION ALL SELECT 'নান্দাইল', 7
    UNION ALL SELECT 'ফুলপুর', 8
    UNION ALL SELECT 'ফুলবাড়ীয়া', 9
    UNION ALL SELECT 'ভালুকা', 10
    UNION ALL SELECT 'ময়মনসিংহ সদর', 11
    UNION ALL SELECT 'মুক্তাগাছা', 12
    UNION ALL SELECT 'হালুয়াঘাট', 13
  ) u WHERE d.`name` = 'ময়মনসিংহ';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'ইসলামপুর' AS n, 1 AS s
    UNION ALL SELECT 'জামালপুর সদর', 2
    UNION ALL SELECT 'দেওয়ানগঞ্জ', 3
    UNION ALL SELECT 'বকশীগঞ্জ', 4
    UNION ALL SELECT 'মাদারগঞ্জ', 5
    UNION ALL SELECT 'মেলান্দহ', 6
    UNION ALL SELECT 'সরিষাবাড়ী', 7
  ) u WHERE d.`name` = 'জামালপুর';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'আটপাড়া' AS n, 1 AS s
    UNION ALL SELECT 'কলমাকান্দা', 2
    UNION ALL SELECT 'কেন্দুয়া', 3
    UNION ALL SELECT 'খালিয়াজুরী', 4
    UNION ALL SELECT 'দুর্গাপুর', 5
    UNION ALL SELECT 'নেত্রকোণা সদর', 6
    UNION ALL SELECT 'পূর্বধলা', 7
    UNION ALL SELECT 'বারহাট্টা', 8
    UNION ALL SELECT 'মদন', 9
    UNION ALL SELECT 'মোহনগঞ্জ', 10
  ) u WHERE d.`name` = 'নেত্রকোণা';
INSERT INTO `upazilas` (`district_id`, `name`, `sort_order`)
  SELECT d.`id`, u.n, u.s FROM `districts` d JOIN (
    SELECT 'ঝিনাইগাতী' AS n, 1 AS s
    UNION ALL SELECT 'নকলা', 2
    UNION ALL SELECT 'নালিতাবাড়ী', 3
    UNION ALL SELECT 'শেরপুর সদর', 4
    UNION ALL SELECT 'শ্রীবরদী', 5
  ) u WHERE d.`name` = 'শেরপুর';

-- 4. Tell Laravel this migration has run (so `php artisan migrate` skips it)
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_12_14_000001_create_upazilas', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`;
