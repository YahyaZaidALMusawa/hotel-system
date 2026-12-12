<?php

namespace App\Providers;

use App\DAL\Contracts\AuditLogRepositoryInterface;
use App\DAL\Contracts\BackupRepositoryInterface;
use App\DAL\Contracts\BillingRepositoryInterface;
use App\DAL\Contracts\BookingRepositoryInterface;
use App\DAL\Contracts\CancellationRepositoryInterface;
use App\DAL\Contracts\CustomerRepositoryInterface;
use App\DAL\Contracts\NotificationRepositoryInterface;
use App\DAL\Contracts\PaymentRepositoryInterface;
use App\DAL\Contracts\ReportRepositoryInterface;
use App\DAL\Contracts\RoleRepositoryInterface;
use App\DAL\Contracts\RoomRepositoryInterface;
use App\DAL\Contracts\RoomStatusRepositoryInterface;
use App\DAL\Contracts\RoomTypeRepositoryInterface;
use App\DAL\Contracts\SeasonRepositoryInterface;
use App\DAL\Contracts\StayOperationsRepositoryInterface;
use App\DAL\Contracts\TransactionManagerInterface;
use App\DAL\Contracts\UserRepositoryInterface;
use App\DAL\Repositories\AuditLogRepository;
use App\DAL\Repositories\BackupRepository;
use App\DAL\Repositories\BillingRepository;
use App\DAL\Repositories\BookingRepository;
use App\DAL\Repositories\CancellationRepository;
use App\DAL\Repositories\CustomerRepository;
use App\DAL\Repositories\NotificationRepository;
use App\DAL\Repositories\PaymentRepository;
use App\DAL\Repositories\ReportRepository;
use App\DAL\Repositories\RoleRepository;
use App\DAL\Repositories\RoomRepository;
use App\DAL\Repositories\RoomStatusRepository;
use App\DAL\Repositories\RoomTypeRepository;
use App\DAL\Repositories\SeasonRepository;
use App\DAL\Repositories\StayOperationsRepository;
use App\DAL\Repositories\UserRepository;
use App\DAL\Support\DatabaseTransactionManager;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TransactionManagerInterface::class, DatabaseTransactionManager::class);
        $this->app->bind(RoleRepositoryInterface::class, RoleRepository::class);
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
        $this->app->bind(AuditLogRepositoryInterface::class, AuditLogRepository::class);
        $this->app->bind(RoomTypeRepositoryInterface::class, RoomTypeRepository::class);
        $this->app->bind(RoomStatusRepositoryInterface::class, RoomStatusRepository::class);
        $this->app->bind(RoomRepositoryInterface::class, RoomRepository::class);
        $this->app->bind(SeasonRepositoryInterface::class, SeasonRepository::class);
        $this->app->bind(CustomerRepositoryInterface::class, CustomerRepository::class);
        $this->app->bind(BookingRepositoryInterface::class, BookingRepository::class);
        $this->app->bind(NotificationRepositoryInterface::class, NotificationRepository::class);
        $this->app->bind(StayOperationsRepositoryInterface::class, StayOperationsRepository::class);
        $this->app->bind(BillingRepositoryInterface::class, BillingRepository::class);
        $this->app->bind(PaymentRepositoryInterface::class, PaymentRepository::class);
        $this->app->bind(CancellationRepositoryInterface::class, CancellationRepository::class);
        $this->app->bind(ReportRepositoryInterface::class, ReportRepository::class);
        $this->app->bind(BackupRepositoryInterface::class, BackupRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
