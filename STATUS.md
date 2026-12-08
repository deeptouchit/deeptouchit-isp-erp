১. সম্পন্ন কাজ
প্যাকেজ আপগ্রেড ও ডাউনগ্রেড (/package/change): প্রো-রেটা (pro-rata) হিসাব, bKash পেমেন্ট (keep_expiry_pay), মেয়াদ সমন্বয় (adjust_expiry) এবং MikroTik PPP প্রোফাইল সিঙ্কসহ প্যাকেজ পরিবর্তনের সুবিধা যুক্ত করা হয়েছে (কমিট: f83830a)।
ড্যাশবোর্ডে ৪টি নতুন কুইক-অ্যাকশন বাটন: Notifications, Bill History, Router Login (/router-login — Smart Gateway Auto-Detect) এবং About App (/about) পেজ ও বাটন যুক্ত করা হয়েছে (কমিট: 565a959)।
নোটিফিকেশন HTTP 500 ফিক্স: প্রোডাকশন MySQL-এ notifications টেবিল না থাকলে যেন HTTP 500 এরর না আসে, সেজন্য Schema::hasTable('notifications') গার্ড যুক্ত করা হয়েছে (কমিট: 2787469)।
টেস্ট ও ডিপ্লয়মেন্ট: php -l, php artisan view:cache এবং Customer Portal ফিচার টেস্ট পাস করে সব পরিবর্তন origin/main-এ পুশ করা হয়েছে।
২. পরিবর্তিত ও নতুন ফাইল
CustomerPackageChangeService.php
CustomerPortalServicesController.php
CustomerPortalNotificationController.php
customer.php
dashboard.blade.php
router-login.blade.php
about.blade.php
CustomerPortalProfileEditTest.php
৩. পরবর্তী ৩টি ধাপ
লাইভ সার্ভারে যাচাই: প্রোডাকশন ইউআরএল (https://somitysoft.com/portal/speednet/notifications, /router-login, /about, /package/change) ব্রাউজারে ওপেন করে কোনো এরর ছাড়া লোড হচ্ছে কি না তা পরীক্ষা করা।
মোবাইল ও ডেস্কটপ UI চেক: ড্যাশবোর্ডের নতুন ৪টি বাটন এবং /router-login ও /about পেজের রেসপন্সিভনেস যাচাই করা।
নোটিফিকেশন ডাটাবেস মাইগ্রেশন (প্রয়োজনে): লাইভ সার্ভারে notifications টেবিল প্রয়োজন হলে সংশ্লিষ্ট মাইগ্রেশন চালানো।