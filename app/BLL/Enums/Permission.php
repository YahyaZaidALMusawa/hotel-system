<?php

namespace App\BLL\Enums;

enum Permission: string
{
    case DASHBOARD_VIEW = 'dashboard.view';
    case ROOMS_VIEW = 'rooms.view';
    case ROOMS_MANAGE = 'rooms.manage';
    case SEASONS_MANAGE = 'seasons.manage';
    case CUSTOMERS_VIEW = 'customers.view';
    case CUSTOMERS_MANAGE = 'customers.manage';
    case BOOKINGS_VIEW = 'bookings.view';
    case BOOKINGS_CREATE = 'bookings.create';
    case BOOKINGS_EDIT = 'bookings.edit';
    case BOOKINGS_CANCEL = 'bookings.cancel';
    case CHECKIN_EXECUTE = 'checkin.execute';
    case CHECKOUT_EXECUTE = 'checkout.execute';
    case STAYS_EXTEND = 'stays.extend';
    case ROOMS_TRANSFER = 'rooms.transfer';
    case INSPECTIONS_MANAGE = 'inspections.manage';
    case SERVICES_MANAGE = 'services.manage';
    case INVOICES_VIEW = 'invoices.view';
    case PAYMENTS_RECEIVE = 'payments.receive';
    case REVERSALS_APPROVE = 'reversals.approve';
    case REPORTS_VIEW = 'reports.view';
    case USERS_MANAGE = 'users.manage';
    case AUDIT_VIEW = 'audit.view';
    case BACKUP_MANAGE = 'backup.manage';

    public function labelAr(): string
    {
        return match ($this) {
            self::DASHBOARD_VIEW => 'عرض لوحة التحكم ومخطط الغرف',
            self::ROOMS_VIEW => 'عرض الغرف وحالاتها',
            self::ROOMS_MANAGE => 'إدارة الغرف وأنواعها وحالاتها',
            self::SEASONS_MANAGE => 'إدارة المواسم والتسعير الموسمي',
            self::CUSTOMERS_VIEW => 'عرض بيانات النزلاء',
            self::CUSTOMERS_MANAGE => 'إضافة وتعديل بيانات النزلاء',
            self::BOOKINGS_VIEW => 'عرض الحجوزات والعقود',
            self::BOOKINGS_CREATE => 'إنشاء حجز جديد وتوثيق العقد',
            self::BOOKINGS_EDIT => 'تعديل بيانات الحجز',
            self::BOOKINGS_CANCEL => 'إلغاء الحجوزات',
            self::CHECKIN_EXECUTE => 'تسجيل الوصول وتسكين النزلاء',
            self::CHECKOUT_EXECUTE => 'تسجيل المغادرة وإصدار الفاتورة النهائية',
            self::STAYS_EXTEND => 'تمديد الإقامة',
            self::ROOMS_TRANSFER => 'نقل النزلاء بين الغرف',
            self::INSPECTIONS_MANAGE => 'فحص الغرف وتسجيل الأضرار وتجهيزها',
            self::SERVICES_MANAGE => 'تسجيل وتسوية فواتير الخدمات الخارجية',
            self::INVOICES_VIEW => 'عرض الفواتير وسندات القبض',
            self::PAYMENTS_RECEIVE => 'استلام المدفوعات وإصدار سندات القبض',
            self::REVERSALS_APPROVE => 'اعتماد القيود المعاكسة واسترداد المبالغ',
            self::REPORTS_VIEW => 'استخراج التقارير التشغيلية والمالية',
            self::USERS_MANAGE => 'إدارة المستخدمين والأدوار والصلاحيات',
            self::AUDIT_VIEW => 'مراجعة سجل التدقيق والعمليات',
            self::BACKUP_MANAGE => 'النسخ الاحتياطي لقاعدة البيانات',
        };
    }

    /** @return array<string> */
    public static function allValues(): array
    {
        return array_map(static fn (self $p) => $p->value, self::cases());
    }
}
