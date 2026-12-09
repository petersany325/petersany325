<?php

use Illuminate\Support\Facades\Route;
use Plugins\Studio\src\Http\Controllers\StudioAuthController;
use Plugins\Studio\src\Http\Controllers\StudioController;
use Plugins\Studio\src\Http\Controllers\StudioPayController;
use Plugins\Studio\src\Http\Controllers\StudioStaffDeskController;
use Plugins\Studio\src\Http\Controllers\StudioManagerDeskController;
use Plugins\Studio\src\Http\Controllers\StudioSupportController;
use Plugins\Studio\src\Http\Controllers\StudioCartController;
use Plugins\Studio\src\Http\Controllers\StudioChatController;
use Plugins\Studio\src\Http\Controllers\StudioCustomerDeskController;

Route::get('/login', fn () => redirect()->to(url('/auth/customer')))->name('login');
Route::get('/staff', fn () => redirect()->to(url('/staff/desk')));
Route::get('/register', fn () => redirect()->to(url('/auth/customer?tab=register')));

Route::get('/auth/customer', [StudioAuthController::class, 'customer'])->name('studio.auth.customer');
Route::get('/auth/customer/register', fn () => redirect()->to(url('/auth/customer?tab=register')));
Route::post('/auth/customer/sms', [StudioAuthController::class, 'sendCustomer'])->name('studio.auth.customer.sms');
Route::post('/auth/customer/verify', [StudioAuthController::class, 'verifyCustomer'])->name('studio.auth.customer.verify');
Route::get('/auth/staff', [StudioAuthController::class, 'staff'])->name('studio.auth.staff');
Route::post('/auth/staff/sms', [StudioAuthController::class, 'sendStaff'])->name('studio.auth.staff.sms');
Route::post('/auth/staff/verify', [StudioAuthController::class, 'verifyStaff'])->name('studio.auth.staff.verify');
Route::post('/auth/staff/password', [StudioAuthController::class, 'passwordStaff'])->name('studio.auth.staff.password');
Route::post('/auth/restart', [StudioAuthController::class, 'restart'])->name('studio.auth.restart');
Route::post('/auth/logout', [StudioAuthController::class, 'logout'])->name('studio.auth.logout');

Route::get('/studio-manifest.webmanifest', [StudioController::class, 'manifest'])->name('studio.manifest');
Route::get('/studio-sw.js', [StudioController::class, 'serviceWorker'])->name('studio.sw');
Route::post('/studio-webapp/dismiss', [StudioController::class, 'dismissBanner'])->name('studio.webapp.dismiss');
Route::get('/design', [StudioController::class, 'design'])->name('studio.design');
Route::post('/design/lead', [StudioController::class, 'designLead'])->name('studio.design.lead');
Route::post('/chat/ask', [StudioChatController::class, 'ask'])->name('studio.chat.ask');
Route::post('/chat/manager/start', [StudioChatController::class, 'startManager'])->name('studio.chat.manager.start');
Route::post('/chat/manager/message', [StudioChatController::class, 'messageManager'])->name('studio.chat.manager.message');
Route::get('/chat/manager/poll', [StudioChatController::class, 'pollManager'])->name('studio.chat.manager.poll');
Route::get('/design/{slug}', [StudioController::class, 'designService'])->name('studio.design.service');
Route::get('/about', [StudioController::class, 'about'])->name('studio.about');
Route::get('/ai', [StudioController::class, 'ai'])->name('studio.ai');
Route::get('/accounting', [StudioController::class, 'accounting'])->name('studio.accounting');
Route::get('/accounting/m/{slug}', [StudioController::class, 'accountingItem'])->name('studio.accounting.item');
Route::get('/accounting/{slug}', [StudioController::class, 'accountingType'])->name('studio.accounting.type');
Route::get('/computer-accounting', [StudioController::class, 'computerAccounting'])->name('studio.computer');
Route::post('/computer-accounting/cart/add', [StudioCartController::class, 'add'])->name('studio.cart.add');
Route::post('/computer-accounting/cart/remove', [StudioCartController::class, 'remove'])->name('studio.cart.remove');
Route::get('/computer-accounting/cart', [StudioCartController::class, 'show'])->name('studio.cart');
Route::get('/computer-accounting/m/{slug}', [StudioController::class, 'computerAccountingItem'])->name('studio.computer.item');
Route::get('/computer-accounting/{slug}', [StudioController::class, 'computerAccountingType'])->name('studio.computer.type');
Route::get('/projects', [StudioController::class, 'projects'])->name('studio.projects');
Route::get('/receipt-software', [StudioController::class, 'receiptSoftware'])->name('studio.receipt');
Route::get('/contact', [StudioController::class, 'contact'])->name('studio.contact');
Route::get('/agents', [StudioController::class, 'agents'])->name('studio.agents');
Route::post('/agents/apply', [StudioController::class, 'agentsApply'])->name('studio.agents.apply');

Route::get('/repair-shop', [StudioController::class, 'repairShop'])->name('studio.repair');
Route::get('/repair-shop/staff-menu', [StudioController::class, 'repairStaffMenu'])->name('studio.repair.staff');
Route::get('/repair-shop/customer-menu', [StudioController::class, 'repairCustomerMenu'])->name('studio.repair.customer');
Route::get('/repair-shop/m/{slug}', [StudioController::class, 'repairItem'])->name('studio.repair.item');

Route::get('/sites', [StudioController::class, 'sites'])->name('studio.sites');
Route::get('/sites/repair-shop', [StudioController::class, 'repairShop']);
Route::get('/sites/repair-shop/staff-menu', [StudioController::class, 'repairStaffMenu']);
Route::get('/sites/repair-shop/customer-menu', [StudioController::class, 'repairCustomerMenu']);
Route::get('/sites/repair-shop/m/{slug}', [StudioController::class, 'repairItem']);
Route::get('/sites/repair-shop/{slug}', [StudioController::class, 'repairItem']);
Route::get('/sites/{slug}', [StudioController::class, 'sitesSlug']);

Route::get('/support', [StudioSupportController::class, 'show'])->name('studio.support');
Route::post('/support', [StudioSupportController::class, 'send'])->name('studio.support.send');

Route::get('/software/{slug}', [StudioController::class, 'softwareOffer'])->name('studio.software');

Route::get('/pay/cart', [StudioCartController::class, 'pay'])->name('studio.pay.cart');
Route::post('/pay/cart', [StudioCartController::class, 'record'])->name('studio.pay.cart.record');
Route::get('/pay/start', [StudioPayController::class, 'start'])->name('studio.pay.start');
Route::get('/pay/zarinpal', [StudioPayController::class, 'start'])->name('studio.pay.zarinpal');
Route::get('/pay/melli', [StudioPayController::class, 'start'])->name('studio.pay.melli');
Route::post('/pay/record', [StudioPayController::class, 'record'])->name('studio.pay.record');

Route::get('/staff/desk', [StudioStaffDeskController::class, 'home'])->name('studio.staff.desk');
Route::get('/staff/desk/buy', [StudioStaffDeskController::class, 'buy'])->name('studio.staff.buy');
Route::get('/staff/desk/sell', [StudioStaffDeskController::class, 'sell'])->name('studio.staff.sell');
Route::get('/staff/desk/prices', [StudioStaffDeskController::class, 'prices'])->name('studio.staff.prices');
Route::post('/staff/desk/prices', [StudioStaffDeskController::class, 'storePrice'])->name('studio.staff.prices.save');
Route::get('/staff/desk/sales', [StudioStaffDeskController::class, 'sales'])->name('studio.staff.sales');
Route::get('/staff/desk/invoices', [StudioStaffDeskController::class, 'invoices'])->name('studio.staff.invoices');
Route::get('/staff/desk/reps', [StudioStaffDeskController::class, 'reps'])->name('studio.staff.reps');
Route::get('/staff/desk/tickets/{id}', [StudioStaffDeskController::class, 'showTicket'])->name('studio.staff.tickets.show');
Route::post('/staff/desk/tickets/{id}/reply', [StudioStaffDeskController::class, 'replyTicket'])->name('studio.staff.tickets.reply');
Route::post('/staff/desk/tickets/{id}/status', [StudioStaffDeskController::class, 'statusTicket'])->name('studio.staff.tickets.status');
Route::get('/staff/desk/tickets', [StudioStaffDeskController::class, 'tickets'])->name('studio.staff.tickets');
Route::post('/staff/desk/tickets', [StudioStaffDeskController::class, 'storeTicket'])->name('studio.staff.tickets.save');
Route::get('/staff/desk/users/{id}', [StudioStaffDeskController::class, 'showUser'])->name('studio.staff.users.show')->whereNumber('id');
Route::get('/staff/desk/users', [StudioStaffDeskController::class, 'users'])->name('studio.staff.users');
Route::get('/staff/desk/sms', [StudioStaffDeskController::class, 'sms'])->name('studio.staff.sms');
Route::post('/staff/desk/sell', [StudioStaffDeskController::class, 'storeSale'])->name('studio.staff.sell.save');

Route::get('/manager', fn () => redirect()->to(url('/manager/desk')));
Route::get('/manager/desk', [StudioManagerDeskController::class, 'home'])->name('studio.manager.desk');
Route::get('/manager/desk/tickets/{id}', [StudioManagerDeskController::class, 'showTicket'])->name('studio.manager.tickets.show');
Route::post('/manager/desk/tickets/{id}/reply', [StudioManagerDeskController::class, 'replyTicket'])->name('studio.manager.tickets.reply');
Route::post('/manager/desk/tickets/{id}/status', [StudioManagerDeskController::class, 'statusTicket'])->name('studio.manager.tickets.status');
Route::get('/manager/desk/tickets', [StudioManagerDeskController::class, 'tickets'])->name('studio.manager.tickets');
Route::get('/manager/desk/orders', [StudioManagerDeskController::class, 'orders'])->name('studio.manager.orders');
Route::post('/manager/desk/orders/approve', [StudioManagerDeskController::class, 'approveOrder'])->name('studio.manager.orders.approve');
Route::get('/manager/desk/licenses', [StudioManagerDeskController::class, 'licenses'])->name('studio.manager.licenses');
Route::post('/manager/desk/licenses/install', [StudioManagerDeskController::class, 'installLicense'])->name('studio.manager.licenses.install');
Route::get('/manager/desk/support/{id}', [StudioManagerDeskController::class, 'showUser'])->name('studio.manager.support.show')->whereNumber('id');
Route::get('/manager/desk/support', [StudioManagerDeskController::class, 'support'])->name('studio.manager.support');
Route::get('/manager/desk/chat/{id}/poll', [StudioManagerDeskController::class, 'pollChat'])->name('studio.manager.chat.poll');
Route::post('/manager/desk/chat/{id}/reply', [StudioManagerDeskController::class, 'replyChat'])->name('studio.manager.chat.reply');
Route::post('/manager/desk/chat/{id}/close', [StudioManagerDeskController::class, 'closeChat'])->name('studio.manager.chat.close');
Route::get('/manager/desk/chat/{id}', [StudioManagerDeskController::class, 'showChat'])->name('studio.manager.chat.show');
Route::get('/manager/desk/chat', [StudioManagerDeskController::class, 'chat'])->name('studio.manager.chat');

Route::get('/account', [StudioCustomerDeskController::class, 'home'])->name('studio.account');
Route::get('/account/{tab}', [StudioCustomerDeskController::class, 'home'])->where('tab', 'buy|sell|shop|orders|invoices|tickets|support|wallet|serials|prices|license|files');
Route::post('/account/tickets', [StudioCustomerDeskController::class, 'storeTicket'])->name('studio.account.tickets');
Route::post('/account/support', [StudioCustomerDeskController::class, 'storeTicket'])->name('studio.account.support');
Route::post('/account/sell', [StudioCustomerDeskController::class, 'storeSale'])->name('studio.account.sell');
Route::post('/account/buy', [StudioCustomerDeskController::class, 'storeSale'])->name('studio.account.buy');
Route::post('/account/license', [StudioCustomerDeskController::class, 'home'])->name('studio.account.license');
