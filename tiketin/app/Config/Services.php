<?php

namespace Config;

use CodeIgniter\Config\BaseService;

/**
 * Services Configuration file.
 *
 * Services are simply other classes/libraries that the system uses
 * to do its job. This is used by CodeIgniter to allow the core of the
 * framework to be swapped out easily without affecting the usage within
 * the rest of your application.
 *
 * This file holds any application-specific services, or service overrides
 * that you might need. An example has been included with the general
 * method format you should use for your service methods. For more examples,
 * see the core Services file at system/Config/Services.php.
 */
class Services extends BaseService
{
    /*
     * public static function example($getShared = true)
     * {
     *     if ($getShared) {
     *         return static::getSharedInstance('example');
     *     }
     *
     *     return new \CodeIgniter\Example();
     * }
     */

    public static function settings(bool $getShared = true): \App\Services\SettingsService
    {
        return $getShared ? static::getSharedInstance('settings') : new \App\Services\SettingsService();
    }

    public static function activity(bool $getShared = true): \App\Services\ActivityLogger
    {
        return $getShared ? static::getSharedInstance('activity') : new \App\Services\ActivityLogger();
    }

    public static function booking(bool $getShared = true): \App\Services\BookingService
    {
        return $getShared ? static::getSharedInstance('booking') : new \App\Services\BookingService();
    }

    public static function payment(bool $getShared = true): \App\Services\PaymentService
    {
        return $getShared ? static::getSharedInstance('payment') : new \App\Services\PaymentService();
    }

    public static function ticketing(bool $getShared = true): \App\Services\TicketService
    {
        return $getShared ? static::getSharedInstance('ticketing') : new \App\Services\TicketService();
    }

    public static function qrcode(bool $getShared = true): \App\Services\QRCodeService
    {
        return $getShared ? static::getSharedInstance('qrcode') : new \App\Services\QRCodeService();
    }

    public static function checkin(bool $getShared = true): \App\Services\CheckinService
    {
        return $getShared ? static::getSharedInstance('checkin') : new \App\Services\CheckinService();
    }

    public static function report(bool $getShared = true): \App\Services\ReportService
    {
        return $getShared ? static::getSharedInstance('report') : new \App\Services\ReportService();
    }

    public static function mailer(bool $getShared = true): \App\Services\Mailer
    {
        return $getShared ? static::getSharedInstance('mailer') : new \App\Services\Mailer();
    }

    public static function pdf(bool $getShared = true): \App\Services\PdfService
    {
        return $getShared ? static::getSharedInstance('pdf') : new \App\Services\PdfService();
    }
}
