@extends('layouts.customer')

@section('content')

<style>
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

    .em-detail {
        --blue: #2563eb;
        --blue-dark: #1d4ed8;
        --navy: #0b1b3a;
        --ink: #14213d;
        --muted: #6b7a90;
        --line: #e6ebf3;
        --soft: #eef4ff;

        background: #f4f7fc;
        color: var(--ink);
        padding: 28px 0 56px;
        min-height: 70vh;
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
    }

    .em-detail *, .em-detail *::before, .em-detail *::after {
        box-sizing: border-box;
    }

    .em-wrap {
        width: min(1100px, calc(100% - 32px));
        margin: 0 auto;
    }

    .em-back {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 16px;
        color: var(--blue-dark);
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
    }

    .em-back:hover {
        text-decoration: underline;
    }

    /* HERO */
    .em-hero {
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        padding: 28px 32px;
        margin-bottom: 22px;
        border-radius: 20px;
        color: #fff;
        background: linear-gradient(120deg, #0b1b3a 0%, #1e40af 55%, #2563eb 100%);
        box-shadow: 0 14px 34px rgba(37, 99, 235, .22);
    }

    .em-hero::before,
    .em-hero::after {
        content: "";
        position: absolute;
        border-radius: 50%;
        background: rgba(255, 255, 255, .07);
        pointer-events: none;
    }

    .em-hero::before {
        width: 260px;
        height: 260px;
        right: -60px;
        top: -110px;
    }

    .em-hero::after {
        width: 150px;
        height: 150px;
        right: 170px;
        bottom: -90px;
        background: rgba(56, 189, 248, .16);
    }

    .em-hero-text {
        position: relative;
        z-index: 1;
    }

    .em-hero h1 {
        margin: 0 0 6px;
        font-size: 28px;
        font-weight: 800;
    }

    .em-hero p {
        margin: 0;
        color: rgba(255, 255, 255, .78);
        font-size: 14px;
    }

    .em-status {
        position: relative;
        z-index: 1;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 16px;
        border-radius: 999px;
        font-size: 13px;
        font-weight: 800;
        white-space: nowrap;
        background: #fff;
    }

    .em-status.warn { color: #a15c07; }
    .em-status.info { color: #1d4ed8; }
    .em-status.ship { color: #5b3fd1; }
    .em-status.ok { color: #137344; }
    .em-status.bad { color: #b42318; }

    /* ALERT */
    .em-alert {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 13px 16px;
        margin-bottom: 16px;
        border: 1px solid transparent;
        border-radius: 12px;
        font-size: 13px;
    }

    .em-alert.success {
        border-color: #b7ebcb;
        background: #edfbf2;
        color: #137344;
    }

    .em-alert.error {
        border-color: #ffd0cb;
        background: #fff2f0;
        color: #b42318;
    }

    .em-alert ul {
        margin: 6px 0 0;
        padding-left: 18px;
    }

    /* TRACKER */
    .em-track {
        padding: 24px 28px;
        margin-bottom: 22px;
    }

    .em-track-list {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        position: relative;
    }

    .em-track-step {
        position: relative;
        text-align: center;
        padding: 0 6px;
    }

    .em-track-step::before {
        content: "";
        position: absolute;
        top: 20px;
        left: -50%;
        width: 100%;
        height: 3px;
        background: #e2e8f0;
        z-index: 0;
    }

    .em-track-step:first-child::before {
        display: none;
    }

    .em-track-step.done::before {
        background: var(--blue);
    }

    .em-track-dot {
        position: relative;
        z-index: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        border-radius: 50%;
        background: #e2e8f0;
        color: #94a3b8;
        font-size: 15px;
    }

    .em-track-step.done .em-track-dot {
        background: var(--blue);
        color: #fff;
    }

    .em-track-step.current .em-track-dot {
        box-shadow: 0 0 0 6px rgba(37, 99, 235, .16);
    }

    .em-track-label {
        margin-top: 10px;
        font-size: 12.5px;
        font-weight: 700;
        color: #94a3b8;
    }

    .em-track-step.done .em-track-label {
        color: var(--navy);
    }

    /* KARTU */
    .em-card {
        overflow: hidden;
        margin-bottom: 22px;
        border: 1px solid var(--line);
        border-radius: 18px;
        background: #fff;
        box-shadow: 0 6px 22px rgba(20, 33, 61, .05);
    }

    .em-card-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 20px;
        padding: 20px 26px;
        background: #f8faff;
        border-bottom: 1px solid var(--line);
    }

    .em-label {
        display: block;
        margin-bottom: 5px;
        color: #8a97ab;
        font-size: 11.5px;
        font-weight: 600;
    }

    .em-card-head h2 {
        margin: 0;
        font-size: 22px;
        font-weight: 800;
        color: var(--navy);
    }

    .em-date {
        text-align: right;
    }

    .em-date strong {
        font-size: 14px;
        font-weight: 700;
    }

    .em-card-body {
        padding: 24px 26px;
    }

    .em-title {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0 0 16px;
        font-size: 16px;
        font-weight: 800;
        color: var(--navy);
    }

    .em-title .ico {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 10px;
        background: var(--soft);
        color: var(--blue);
        font-size: 14px;
    }

    .em-title.spaced {
        margin-top: 28px;
    }

    /* PRODUK */
    .em-product {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        padding: 16px 0;
        border-bottom: 1px solid #f0f3f8;
    }

    .em-product-info {
        display: flex;
        align-items: center;
        gap: 15px;
        min-width: 0;
    }

    .em-thumb {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        width: 82px;
        height: 82px;
        overflow: hidden;
        border: 1px solid var(--line);
        border-radius: 13px;
        background: #f8faff;
        color: #a5b1c2;
        font-size: 26px;
    }

    .em-thumb img {
        width: 100%;
        height: 100%;
        padding: 6px;
        object-fit: contain;
    }

    .em-product h4 {
        margin: 0 0 7px;
        font-size: 14px;
        font-weight: 700;
        color: var(--navy);
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .em-product p {
        margin: 0;
        color: var(--muted);
        font-size: 12.5px;
    }

    .em-product-subtotal {
        font-size: 15px;
        font-weight: 800;
        white-space: nowrap;
    }

    /* BARIS INFO */
    .em-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 22px;
        align-items: stretch;
        margin-bottom: 32px;
    }

    .em-grid .em-card {
        margin-bottom: 0;
        height: 100%;
    }

    .em-info-row {
        display: flex;
        justify-content: space-between;
        gap: 15px;
        padding: 12px 0;
        border-bottom: 1px solid #f0f3f8;
        font-size: 13px;
    }

    .em-info-row span {
        color: var(--muted);
    }

    .em-info-row strong {
        text-align: right;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .em-muted {
        color: var(--muted);
        font-size: 14px;
    }

    .em-total-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin-top: 18px;
        padding: 15px 18px;
        border-radius: 14px;
        background: var(--soft);
    }

    .em-total-row span {
        font-size: 14px;
        font-weight: 700;
        color: #34445b;
    }

    .em-total-row strong {
        color: var(--blue);
        font-size: 22px;
        font-weight: 800;
        text-align: right;
    }

    .em-bottom {
        display: flex;
        justify-content: flex-end;
        margin-top: 22px;
    }

    .em-btn-shop {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 13px 26px;
        border-radius: 12px;
        background: linear-gradient(120deg, #1d4ed8, #2563eb);
        color: #fff;
        font-size: 14px;
        font-weight: 700;
        text-decoration: none;
        box-shadow: 0 8px 18px rgba(37, 99, 235, .25);
        transition: .2s ease;
    }

    .em-btn-shop:hover {
        transform: translateY(-2px);
        color: #fff;
    }

    /* TOMBOL RETUR */
    .em-btn-retur {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 13px 26px;
        border: 1px solid #ea580c;
        border-radius: 12px;
        background: #fff;
        color: #ea580c;
        font-size: 14px;
        font-weight: 700;
        text-decoration: none;
        transition: .2s ease;
    }

    .em-btn-retur:hover {
        background: #ea580c;
        color: #fff;
        transform: translateY(-2px);
    }

    /* FORM UMUM (RETUR & ULASAN) */
    .em-box {
        margin: 6px 0 18px;
        padding: 20px;
        border-radius: 14px;
    }

    .em-box h4 {
        display: flex;
        align-items: center;
        gap: 9px;
        margin: 0 0 12px;
        font-size: 15px;
        font-weight: 800;
    }

    .em-box label {
        display: block;
        margin: 14px 0 6px;
        font-size: 13px;
        font-weight: 700;
        color: #374151;
    }

    .em-box input,
    .em-box select,
    .em-box textarea {
        display: block;
        width: 100%;
        padding: 11px 13px;
        border: 1px solid #d5deec;
        border-radius: 10px;
        background: #fff;
        color: var(--ink);
        font: inherit;
        font-size: 14px;
    }

    .em-box textarea {
        resize: vertical;
        min-height: 90px;
    }

    .em-box-desc {
        margin: 0 0 6px;
        color: #57534e;
        font-size: 13px;
        line-height: 1.7;
    }

    .em-error {
        margin: 6px 0 0;
        color: #b91c1c;
        font-size: 12.5px;
    }

    .em-submit {
        margin-top: 16px;
        padding: 12px 20px;
        border: 0;
        border-radius: 10px;
        color: #fff;
        font: inherit;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        transition: .2s ease;
    }

    /* RETUR */
    .em-return {
        border: 1px solid #fed7aa;
        background: #fffaf5;
    }

    .em-return h4 {
        color: #9a3412;
    }

    .em-return input:focus,
    .em-return textarea:focus {
        outline: none;
        border-color: #ea580c;
        box-shadow: 0 0 0 3px rgba(234, 88, 12, .12);
    }

    .em-return .em-submit {
        background: #ea580c;
    }

    .em-return .em-submit:hover {
        background: #c2410c;
    }

    .em-history {
        margin: 14px 0;
        padding: 14px 16px;
        border: 1px solid #e7e5e4;
        border-radius: 11px;
        background: #fff;
    }

    .em-history > strong {
        display: block;
        margin-bottom: 6px;
        color: #44403c;
        font-size: 13px;
    }

    .em-history-item {
        padding: 10px 0;
        border-top: 1px solid #f0eeec;
    }

    .em-history-item p {
        margin: 4px 0;
        color: #57534e;
        font-size: 13px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .em-history-item p strong {
        color: #9a3412;
    }

    .em-note {
        margin: 8px 0 0;
        color: #78716c;
        font-size: 13px;
        line-height: 1.7;
    }

    /* PEMBATALAN PESANAN */
    .em-cancel {
        border: 1px solid #fecaca;
        background: #fff7f7;
    }

    .em-cancel h4 {
        color: #b42318;
    }

    .em-cancel select:focus,
    .em-cancel textarea:focus {
        outline: none;
        border-color: #dc2626;
        box-shadow: 0 0 0 3px rgba(220, 38, 38, .12);
    }

    .em-cancel .em-submit {
        background: #dc2626;
    }

    .em-cancel .em-submit:hover {
        background: #b91c1c;
    }

    .em-btn-cancel {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 13px 26px;
        border: 1px solid #dc2626;
        border-radius: 12px;
        background: #fff;
        color: #dc2626;
        font-size: 14px;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
        transition: .2s ease;
    }

    .em-btn-cancel:hover {
        background: #dc2626;
        color: #fff;
    }

    .em-cancel-status {
        margin: 6px 0 18px;
        padding: 16px;
        border: 1px solid #fde68a;
        border-radius: 12px;
        background: #fffbeb;
        color: #92400e;
        font-size: 13px;
        line-height: 1.7;
    }

    .em-cancel-status.approved {
        border-color: #bbf7d0;
        background: #f0fdf4;
        color: #166534;
    }

    .em-cancel-status.rejected {
        border-color: #fecaca;
        background: #fef2f2;
        color: #991b1b;
    }

    /* ULASAN */
    .em-review {
        border: 1px solid #dbeafe;
        background: #f8fbff;
    }

    .em-review h4 {
        color: var(--blue-dark);
    }

    .em-review select:focus,
    .em-review textarea:focus {
        outline: none;
        border-color: var(--blue);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .12);
    }

    .em-review .em-submit {
        background: var(--blue);
    }

    .em-review .em-submit:hover {
        background: var(--blue-dark);
    }

    .em-stars {
        color: #f59e0b;
        font-size: 22px;
        letter-spacing: 2px;
    }

    .em-rating-text {
        margin: 6px 0;
        color: #475467;
        font-size: 13px;
    }

    .em-comment {
        margin: 0 0 8px;
        color: #475467;
        font-size: 14px;
        line-height: 1.7;
        overflow-wrap: anywhere;
    }

    .em-review-note {
        margin: 0;
        color: #15803d;
        font-size: 13px;
    }

    @media (max-width: 760px) {
        .em-detail {
            padding: 18px 0 40px;
        }

        .em-hero {
            flex-direction: column;
            align-items: flex-start;
            padding: 22px 20px;
        }

        .em-hero h1 {
            font-size: 23px;
        }

        .em-track {
            padding: 20px 10px;
        }

        .em-track-dot {
            width: 36px;
            height: 36px;
            font-size: 13px;
        }

        .em-track-step::before {
            top: 17px;
        }

        .em-track-label {
            font-size: 11px;
        }

        .em-card-head {
            flex-direction: column;
            align-items: flex-start;
            padding: 18px;
        }

        .em-date {
            text-align: left;
        }

        .em-card-body {
            padding: 18px;
        }

        .em-grid {
            grid-template-columns: 1fr;
            gap: 22px;
        }

        .em-product {
            flex-direction: column;
            align-items: flex-start;
        }

        .em-product-subtotal {
            margin-left: 97px;
        }

        .em-box {
            padding: 15px;
        }

        .em-submit {
            width: 100%;
        }

        .em-bottom .em-btn-shop,
        .em-bottom .em-btn-retur {
            width: 100%;
            justify-content: center;
        }
    }

    /* TOMBOL BELANJA DI CARD PEMBAYARAN */
    .em-payment-action {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-top: 20px;
    }

    .em-payment-action .em-btn-shop {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 12px 24px;
        border-radius: 12px;
        background: linear-gradient(120deg, #1d4ed8, #2563eb);
        color: #fff;
        font-size: 14px;
        font-weight: 700;
        text-decoration: none;
    }

    @media (max-width: 760px) {
        .em-grid {
            margin-bottom: 22px;
        }

        .em-payment-action .em-btn-shop {
            width: 100%;
            justify-content: center;
        }
    }

/* ======================================
   RIWAYAT RETUR PRODUK
====================================== */

.em-return-history {
    margin-top: 20px;
    padding: 20px;
    border: 1px solid #e8edf4;
    border-radius: 14px;
    background: #f9fafc;
}

.em-return-history-heading {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 17px;
}

.em-return-history-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    border-radius: 11px;
    background: #fff3e8;
    color: #c45b18;
    font-size: 17px;
}

.em-return-history-heading h4 {
    margin: 0 0 3px;
    color: #253044;
    font-size: 15px;
    font-weight: 700;
}

.em-return-history-heading p {
    margin: 0;
    color: #8490a1;
    font-size: 12px;
    line-height: 1.5;
}

.em-return-history-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.em-return-history-card {
    overflow: hidden;
    border: 1px solid #e5eaf1;
    border-radius: 12px;
    background: #fff;
    transition: box-shadow .2s ease;
}

.em-return-history-card:hover {
    box-shadow: 0 4px 14px rgba(20, 35, 60, .05);
}

/* Header */
.em-return-history-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 14px 16px;
    border-bottom: 1px solid #edf0f5;
}

.em-return-history-date {
    display: flex;
    align-items: center;
    gap: 10px;
}

.em-return-date-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 35px;
    height: 35px;
    flex-shrink: 0;
    border-radius: 9px;
    background: #f2f5fa;
    color: #64748b;
}

.em-return-history-date strong {
    display: block;
    color: #273449;
    font-size: 13px;
    font-weight: 700;
}

.em-return-history-date small {
    display: block;
    margin-top: 3px;
    color: #8994a5;
    font-size: 11px;
}

/* Status badge */
.em-return-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}

.em-return-status.pending {
    color: #a16207;
    background: #fef3c7;
}

.em-return-status.approved {
    color: #15803d;
    background: #dcfce7;
}

.em-return-status.rejected {
    color: #b91c1c;
    background: #fee2e2;
}

.em-return-status.completed {
    color: #047857;
    background: #d1fae5;
}

/* Content */
.em-return-history-content {
    display: flex;
    flex-direction: column;
    gap: 13px;
    padding: 15px 16px;
}

.em-return-detail {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.em-return-detail-label {
    display: flex;
    align-items: center;
    gap: 7px;
    color: #8490a1;
    font-size: 11px;
    font-weight: 600;
}

.em-return-detail-label i {
    width: 14px;
    color: #8b98aa;
}

.em-return-detail > strong {
    color: #344054;
    font-size: 13px;
    font-weight: 700;
}

.em-return-detail > p {
    margin: 0;
    color: #526075;
    font-size: 13px;
    line-height: 1.65;
    overflow-wrap: anywhere;
}

/* Catatan admin */
.em-return-admin-note {
    padding: 12px 14px;
    border-radius: 9px;
    border-left: 3px solid;
}

.em-return-admin-note.pending {
    border-color: #d97706;
    background: #fffbeb;
}

.em-return-admin-note.approved {
    border-color: #16a34a;
    background: #f0fdf4;
}

.em-return-admin-note.rejected {
    border-color: #dc2626;
    background: #fef2f2;
}

.em-return-admin-note.completed {
    border-color: #059669;
    background: #ecfdf5;
}

.em-return-admin-note-title {
    display: flex;
    align-items: center;
    gap: 7px;
    margin-bottom: 5px;
    color: #475467;
    font-size: 11px;
    font-weight: 700;
}

.em-return-admin-note p {
    margin: 0;
    color: #526075;
    font-size: 12px;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

/* Status message */
.em-return-status-message {
    display: flex;
    align-items: flex-start;
    gap: 9px;
    padding: 11px 12px;
    border-radius: 9px;
    font-size: 12px;
    line-height: 1.55;
}

.em-return-status-message i {
    margin-top: 2px;
    flex-shrink: 0;
}

.em-return-status-message.pending {
    color: #92400e;
    background: #fffbeb;
}

.em-return-status-message.approved {
    color: #166534;
    background: #f0fdf4;
}

.em-return-status-message.rejected {
    color: #991b1b;
    background: #fef2f2;
}

.em-return-status-message.completed {
    color: #065f46;
    background: #ecfdf5;
}

/* Mobile */
@media (max-width: 576px) {
    .em-return-history {
        padding: 13px;
        margin-top: 15px;
    }

    .em-return-history-heading h4 {
        font-size: 14px;
    }

    .em-return-history-card-header {
        align-items: flex-start;
        padding: 12px;
    }

    .em-return-history-content {
        padding: 13px 12px;
        gap: 11px;
    }

    .em-return-status {
        margin-left: 45px;
    }
}

</style>

@php
    $statusMap = [
        'menunggu' => ['warn', 'fa-clock'],
        'menunggu_pembayaran' => ['warn', 'fa-clock'],
        'dibayar' => ['ok', 'fa-circle-check'],
        'diproses' => ['info', 'fa-gear'],
        'dikirim' => ['ship', 'fa-truck-fast'],
        'selesai' => ['ok', 'fa-circle-check'],
        'dibatalkan' => ['bad', 'fa-circle-xmark'],
    ];

    $statusKey = $pesanan->status_pesanan ?? 'menunggu';
    [$statusClass, $statusIcon] = $statusMap[$statusKey] ?? ['info', 'fa-circle-info'];

    $langkah = [
        ['key' => 'menunggu', 'label' => 'Dipesan', 'icon' => 'fa-receipt'],
        ['key' => 'diproses', 'label' => 'Diproses', 'icon' => 'fa-gear'],
        ['key' => 'dikirim', 'label' => 'Dikirim', 'icon' => 'fa-truck-fast'],
        ['key' => 'selesai', 'label' => 'Selesai', 'icon' => 'fa-circle-check'],
    ];

    $urutan = array_column($langkah, 'key');
    $indeksSekarang = $statusKey === 'menunggu_pembayaran' ? 0 : array_search($statusKey, $urutan);
    $indeksSekarang = $indeksSekarang === false ? 0 : $indeksSekarang;
@endphp

<div class="em-detail">
    <div class="em-wrap">

        <a href="{{ route('pesanan-saya.index') }}" class="em-back" wire:navigate>
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Pesanan Saya
        </a>

        {{-- HERO --}}
        <header class="em-hero">
            <div class="em-hero-text">
                <h1>Detail Pesanan</h1>
                <p>Informasi lengkap transaksi ELECTROMART kamu.</p>
            </div>

            <span id="statusPesananBadge" class="em-status {{ $statusClass }}">
                <i id="statusPesananIcon" class="fa-solid {{ $statusIcon }}"></i>
                <span id="statusPesananText">
                    {{ ucwords(str_replace('_', ' ', $statusKey)) }}
                </span>
            </span>
        </header>

   {{-- NOTIFIKASI SWEETALERT --}}            
        @push('scripts')
        <script>
        function initOrderDetailNotifications() {
            const page = document.querySelector('.em-detail');

            if (!page || page.dataset.notificationsInitialized === 'true') {
                return;
            }

            page.dataset.notificationsInitialized = 'true';

            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: @json(session('success')),
                    confirmButtonText: 'Oke',
                    confirmButtonColor: '#155eef'
                });
            @elseif (session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal!',
                    text: @json(session('error')),
                    confirmButtonText: 'Oke',
                    confirmButtonColor: '#155eef'
                });
            @elseif ($errors->any())
                Swal.fire({
                    icon: 'error',
                    title: 'Periksa Kembali Data!',
                    html: @json(implode('<br>', $errors->all())),
                    confirmButtonText: 'Oke',
                    confirmButtonColor: '#155eef'
                });
            @endif
        }

        initOrderDetailNotifications();

        if (!window.emOrderDetailNotificationNavigationInitialized) {
            window.emOrderDetailNotificationNavigationInitialized = true;
            document.addEventListener('livewire:navigated', initOrderDetailNotifications);
        }
        </script>
        @endpush
            
        {{-- PROGRES PESANAN --}}
        @if ($statusKey === 'dibatalkan')
            <div class="em-alert error">
                <i class="fa-solid fa-circle-xmark"></i>
                <div>Pesanan ini telah dibatalkan.</div>
            </div>
        @else
            <section class="em-card em-track">
                <div class="em-track-list">
                    @foreach ($langkah as $i => $step)
                        <div class="em-track-step {{ $i <= $indeksSekarang ? 'done' : '' }} {{ $i === $indeksSekarang ? 'current' : '' }}">
                            <span class="em-track-dot">
                                <i class="fa-solid {{ $step['icon'] }}"></i>
                            </span>
                            <div class="em-track-label">{{ $step['label'] }}</div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- PRODUK --}}
        <section class="em-card">
            <div class="em-card-head">
                <div>
                    <span class="em-label">Nomor pesanan</span>
                    <h2>#{{ $pesanan->nomor_pesanan }}</h2>
                </div>

                <div class="em-date">
                    <span class="em-label">Tanggal pesanan</span>
                    <strong>
                        {{ $pesanan->tanggal_pesanan
                            ? \Illuminate\Support\Carbon::parse($pesanan->tanggal_pesanan)->format('d M Y, H:i')
                            : '-' }}
                    </strong>
                </div>
            </div>

            <div class="em-card-body">
                <h3 class="em-title">
                    <span class="ico"><i class="fa-solid fa-box-open"></i></span>
                    Produk yang Dibeli
                </h3>

                @forelse ($pesanan->detailPesanan as $detail)
                    <div class="em-product">
                        <div class="em-product-info">
                            <div class="em-thumb">
                                @if ($detail->produk && $detail->produk->gambar)
                                    <img
                                        src="{{ asset('storage/' . $detail->produk->gambar) }}"
                                        alt="{{ $detail->produk->nama_produk }}"
                                        loading="lazy"
                                    >
                                @else
                                    <i class="fa-solid fa-box"></i>
                                @endif
                            </div>

                            <div>
                                <h4>{{ $detail->produk->nama_produk ?? 'Produk tidak tersedia' }}</h4>

                                @if ($detail->id_varian && $detail->varian)
                                    <p>
                                        Varian:
                                        {{ $detail->varian->nama_varian }}

                                        @if ($detail->varian->warna)
                                            · {{ $detail->varian->warna }}
                                        @endif

                                        @if ($detail->varian->kapasitas)
                                            · {{ $detail->varian->kapasitas }}
                                        @endif
                                    </p>
                                @endif

                                <p>
                                    {{ $detail->jumlah }} barang &times;
                                    Rp{{ number_format((float) $detail->harga_satuan, 0, ',', '.') }}
                                </p>
                            </div>
                        </div>

                        <strong class="em-product-subtotal">
                            Rp{{ number_format((float) $detail->subtotal, 0, ',', '.') }}
                        </strong>
                    </div>

                                        
                    {{-- RIWAYAT RETUR PRODUK --}}
                    @if ($pesanan->status_pesanan === 'selesai' && auth()->check())
                        @php
                            $daftarRetur = $detail->returProduk ?? collect();

                            $statusReturMap = [
                                'diajukan' => [
                                    'label' => 'Menunggu Pemeriksaan',
                                    'ikon' => 'fa-clock',
                                    'class' => 'pending',
                                ],
                                'disetujui' => [
                                    'label' => 'Retur Disetujui',
                                    'ikon' => 'fa-circle-check',
                                    'class' => 'approved',
                                ],
                                'ditolak' => [
                                    'label' => 'Retur Ditolak',
                                    'ikon' => 'fa-circle-xmark',
                                    'class' => 'rejected',
                                ],
                                'selesai' => [
                                    'label' => 'Retur Selesai',
                                    'ikon' => 'fa-check-double',
                                    'class' => 'completed',
                                ],
                            ];
                        @endphp

                        @if ($daftarRetur->isNotEmpty())
                            <div class="em-return-history">

                                <div class="em-return-history-heading">
                                    <div class="em-return-history-icon">
                                        <i class="fa-solid fa-rotate-left"></i>
                                    </div>

                                    <div>
                                        <h4>Riwayat Retur Produk</h4>
                                        <p>Informasi perkembangan pengajuan retur produk kamu.</p>
                                    </div>
                                </div>

                                <div class="em-return-history-list">
                                    @foreach ($daftarRetur->sortByDesc('tanggal_retur') as $retur)
                                        @php
                                            $statusInfo = $statusReturMap[$retur->status_retur]
                                                ?? [
                                                    'label' => ucwords(str_replace('_', ' ', $retur->status_retur)),
                                                    'ikon' => 'fa-circle-info',
                                                    'class' => 'pending',
                                                ];
                                        @endphp

                                        <div class="em-return-history-card">

                                            {{-- HEADER CARD --}}
                                            <div class="em-return-history-card-header">
                                                <div class="em-return-history-date">
                                                    <span class="em-return-date-icon">
                                                        <i class="fa-regular fa-calendar"></i>
                                                    </span>

                                                    <div>
                                                        <strong>Pengajuan Retur</strong>
                                                        <small>
                                                            {{ $retur->tanggal_retur
                                                                ? \Illuminate\Support\Carbon::parse($retur->tanggal_retur)->format('d M Y, H:i')
                                                                : '-' }}
                                                        </small>
                                                    </div>
                                                </div>

                                                <span class="em-return-status {{ $statusInfo['class'] }}">
                                                    <i class="fa-solid {{ $statusInfo['ikon'] }}"></i>
                                                    {{ $statusInfo['label'] }}
                                                </span>
                                            </div>

                                            {{-- INFORMASI RETUR --}}
                                            <div class="em-return-history-content">

                                                <div class="em-return-detail">
                                                    <span class="em-return-detail-label">
                                                        <i class="fa-solid fa-box"></i>
                                                        Jumlah Retur
                                                    </span>

                                                    <strong>{{ $retur->jumlah_retur }} produk</strong>
                                                </div>

                                                <div class="em-return-detail">
                                                    <span class="em-return-detail-label">
                                                        <i class="fa-solid fa-comment-dots"></i>
                                                        Alasan Pengajuan
                                                    </span>

                                                    <p>{{ $retur->alasan }}</p>
                                                </div>

                                                @if ($retur->keputusan_admin)
                                                    <div class="em-return-admin-note {{ $statusInfo['class'] }}">
                                                        <div class="em-return-admin-note-title">
                                                            <i class="fa-solid fa-user-shield"></i>
                                                            Catatan Admin
                                                        </div>

                                                        <p>{{ $retur->keputusan_admin }}</p>
                                                    </div>
                                                @endif

                                                {{-- PESAN BERDASARKAN STATUS --}}
                                                <div class="em-return-status-message {{ $statusInfo['class'] }}">
                                                    @if ($retur->status_retur === 'diajukan')
                                                        <i class="fa-solid fa-clock"></i>
                                                        <span>
                                                            Pengajuan kamu sedang menunggu pemeriksaan admin.
                                                        </span>

                                                    @elseif ($retur->status_retur === 'disetujui')
                                                        <i class="fa-solid fa-circle-check"></i>
                                                        <span>
                                                            Pengajuan retur kamu telah disetujui.
                                                            Silakan periksa catatan admin untuk instruksi selanjutnya.
                                                        </span>

                                                    @elseif ($retur->status_retur === 'ditolak')
                                                        <i class="fa-solid fa-circle-xmark"></i>
                                                        <span>
                                                            Pengajuan retur kamu ditolak.
                                                            Silakan periksa catatan keputusan admin.
                                                        </span>

                                                    @elseif ($retur->status_retur === 'selesai')
                                                        <i class="fa-solid fa-check-double"></i>
                                                        <span>
                                                            Proses retur kamu telah selesai.
                                                        </span>
                                                    @endif
                                                </div>

                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endif

                    {{-- ULASAN PRODUK --}}
                    @if ($pesanan->status_pesanan === 'selesai' && $detail->produk && auth()->check())

                        @php
                            $ulasanSaya = $detail->ulasanProduk->first();
                        @endphp

                        <div class="em-box em-review">
                            @if ($ulasanSaya)

                                <h4>
                                    <i class="fa-solid fa-star"></i>
                                    Ulasan Kamu
                                </h4>

                                <div class="em-stars">
                                    {{ str_repeat('★', (int) $ulasanSaya->rating) }}{{ str_repeat('☆', 5 - (int) $ulasanSaya->rating) }}
                                </div>

                                <p class="em-rating-text">
                                    Rating: {{ $ulasanSaya->rating }}/5
                                </p>

                                <p class="em-comment">
                                    {{ $ulasanSaya->komentar ?: 'Kamu memberikan rating tanpa komentar.' }}
                                </p>

                                <p class="em-review-note">
                                    <i class="fa-solid fa-circle-check"></i>
                                    Ulasan sudah dikirim dan tidak dapat diubah.
                                </p>

                            @else

                                <h4>
                                    <i class="fa-solid fa-star"></i>
                                    Beri Ulasan Produk
                                </h4>

                                <p class="em-box-desc">
                                    Bagikan pengalaman kamu setelah menerima produk.
                                </p>

                                <form
                                    action="{{ route('ulasan.store', ['idDetailPesanan' => $detail->id_detail_pesanan]) }}"
                                    method="POST"
                                >
                                    @csrf

                                    <label for="rating-{{ $detail->id_detail_pesanan }}">
                                        Rating bintang
                                    </label>

                                    <select
                                        id="rating-{{ $detail->id_detail_pesanan }}"
                                        name="rating"
                                        required
                                    >
                                        <option value="">Pilih rating</option>

                                        @for ($bintang = 5; $bintang >= 1; $bintang--)
                                            <option
                                                value="{{ $bintang }}"
                                                @selected((int) old('rating') === $bintang)
                                            >
                                                {{ $bintang }} bintang
                                            </option>
                                        @endfor
                                    </select>

                                    <label for="komentar-{{ $detail->id_detail_pesanan }}">
                                        Komentar (opsional)
                                    </label>

                                    <textarea
                                        id="komentar-{{ $detail->id_detail_pesanan }}"
                                        name="komentar"
                                        rows="3"
                                        maxlength="2000"
                                        placeholder="Bagaimana pengalamanmu menggunakan produk ini?"
                                    >{{ old('komentar') }}</textarea>
                    
                                    <button type="submit" class="em-submit">
                                        Kirim Ulasan
                                    </button>
                                </form>

                            @endif
                        </div>
                    @endif

                @empty
                    <p class="em-muted">Rincian produk untuk pesanan ini belum tersedia.</p>
                @endforelse

                @if ($pesanan->status_pesanan === 'selesai' && auth()->check())
                    @php
                        $adaProdukBisaDiretur = $pesanan->detailPesanan->contains(function ($detail) {
                            $jumlahSudahDiretur = ($detail->returProduk ?? collect())
                                ->whereIn('status_retur', ['diajukan', 'disetujui', 'selesai'])
                                ->sum('jumlah_retur');

                            return (int) $detail->jumlah > (int) $jumlahSudahDiretur;
                        });
                    @endphp

                    @if ($adaProdukBisaDiretur)
                        <div class="em-bottom">
                            <a
                                href="{{ route('pesanan-saya.retur.create', $pesanan->id_pesanan) }}"
                                class="em-btn-retur"
                                wire:navigate
                            >
                                <i class="fa-solid fa-rotate-left"></i>
                                Ajukan Retur Produk
                            </a>
                        </div>
                    @endif
                @endif

            </div>
        </section>

        <div class="em-grid">

            {{-- ALAMAT & PENGIRIMAN --}}
            <section class="em-card">
                <div class="em-card-body">
                    <h3 class="em-title">
                        <span class="ico"><i class="fa-solid fa-location-dot"></i></span>
                        Alamat Pengiriman
                    </h3>

                    @if ($pesanan->alamat)
                        @foreach ([
                            'nama_penerima' => 'Nama Penerima',
                            'no_telp' => 'Nomor Telepon',
                            'alamat_lengkap' => 'Alamat',
                            'kelurahan' => 'Kelurahan',
                            'kecamatan' => 'Kecamatan',
                            'kota' => 'Kota/Kabupaten',
                            'provinsi' => 'Provinsi',
                            'kode_pos' => 'Kode Pos',
                        ] as $field => $label)
                            @if (filled(data_get($pesanan->alamat, $field)))
                                <div class="em-info-row">
                                    <span>{{ $label }}</span>
                                    <strong>{{ data_get($pesanan->alamat, $field) }}</strong>
                                </div>
                            @endif
                        @endforeach
                    @else
                        <p class="em-muted">Informasi alamat tidak tersedia.</p>
                    @endif

                    <h3 class="em-title spaced">
                        <span class="ico"><i class="fa-solid fa-truck-fast"></i></span>
                        Informasi Pengiriman
                    </h3>

                    @if ($pesanan->pengiriman)
                        <div class="em-info-row">
                            <span>Ekspedisi</span>
                            <strong>
                                {{ $pesanan->pengiriman->ekspedisi->nama_ekspedisi ?? 'Belum ditentukan' }}
                            </strong>
                        </div>

                        <div class="em-info-row">
                            <span>Status Pengiriman</span>
                            <strong>
                                {{ ucwords(str_replace('_', ' ', $pesanan->pengiriman->status_pengiriman ?? 'menunggu')) }}
                            </strong>
                        </div>

                        <div class="em-info-row">
                            <span>Nomor Resi</span>
                            <strong>{{ $pesanan->pengiriman->no_resi ?: 'Belum tersedia' }}</strong>
                        </div>

                        <div class="em-info-row">
                            <span>Tanggal Pengiriman</span>
                            <strong>
                                {{ $pesanan->pengiriman->tanggal_pengiriman
                                    ? \Illuminate\Support\Carbon::parse($pesanan->pengiriman->tanggal_pengiriman)->format('d M Y, H:i')
                                    : 'Belum dikirim' }}
                            </strong>
                        </div>
                    @else
                        <p class="em-muted">Informasi pengiriman belum tersedia.</p>
                    @endif
                </div>
            </section>

            {{-- PEMBAYARAN --}}
            <section class="em-card">
                <div class="em-card-body">
                    <h3 class="em-title">
                        <span class="ico"><i class="fa-solid fa-credit-card"></i></span>
                        Informasi Pembayaran
                    </h3>

                    @if ($pesanan->pembayaran)
                        <div class="em-info-row">
                            <span>Metode Pembayaran</span>
                            <strong>{{ strtoupper($pesanan->pembayaran->metode_pembayaran ?? '-') }}</strong>
                        </div>

                        <div class="em-info-row">
                            <span>Status Pembayaran</span>
                            <strong id="statusPembayaranText">
                                {{ ucwords(str_replace('_', ' ', $pesanan->pembayaran->status_pembayaran ?? 'menunggu')) }}
                            </strong>
                        </div>

                        <div class="em-info-row">
                            <span>Tanggal Pembayaran</span>
                            <strong>
                                {{ $pesanan->pembayaran->tanggal_pembayaran
                                    ? \Illuminate\Support\Carbon::parse($pesanan->pembayaran->tanggal_pembayaran)->format('d M Y, H:i')
                                    : 'Belum dibayar' }}
                            </strong>
                        </div>
                    @else
                        <p class="em-muted">Informasi pembayaran belum tersedia.</p>
                    @endif

                    <h3 class="em-title spaced">
                        <span class="ico"><i class="fa-solid fa-file-invoice-dollar"></i></span>
                        Rincian Total
                    </h3>

                    <div class="em-info-row">
                        <span>Subtotal Produk</span>
                        <strong>
                            Rp{{ number_format((float) $pesanan->detailPesanan->sum('subtotal'), 0, ',', '.') }}
                        </strong>
                    </div>

                    <div class="em-info-row">
                        <span>Ongkos Kirim</span>
                        <strong>Rp{{ number_format((float) $pesanan->ongkir, 0, ',', '.') }}</strong>
                    </div>

                    <div class="em-total-row">
                        <span>Total Pembayaran</span>
                        <strong>
                            Rp{{ number_format((float) $pesanan->total_harga, 0, ',', '.') }}
                        </strong>
                    </div>

                    <div class="em-payment-action">

                        {{-- TOMBOL BAYAR ULANG MIDTRANS --}}
                        @if (
                            $pesanan->status_pesanan === 'menunggu_pembayaran' &&
                            $pesanan->pembayaran &&
                            $pesanan->pembayaran->metode_pembayaran === 'midtrans' &&
                            in_array($pesanan->pembayaran->status_pembayaran, ['menunggu', 'gagal'], true)
                        )
                            <div id="midtransMessage" class="em-alert error" style="display:none;"></div>

                            <form
                                id="formBayarUlang"
                                action="{{ route('pesanan-saya.bayar-ulang', $pesanan->id_pesanan) }}"
                                method="POST"
                                style="width:100%;"
                            >
                                @csrf

                                <button
                                    type="submit"
                                    id="btnBayarUlang"
                                    class="em-btn-shop"
                                    style="width:100%;justify-content:center;border:none;cursor:pointer;"
                                >
                                    <i class="fa-solid fa-credit-card"></i>
                                    {{ $pesanan->pembayaran->status_pembayaran === 'gagal'
                                        ? 'Coba Bayar Lagi'
                                        : 'Lanjutkan Pembayaran' }}
                                </button>
                            </form>
                        @endif

                        {{-- TOMBOL BELANJA LAGI --}}
                        <a href="{{ route('shop.index') }}" class="em-btn-shop" wire:navigate>
                            <i class="fa-solid fa-bag-shopping"></i>
                            Belanja Lagi
                        </a>

                    </div>
                </div>
            </section>

        </div>

        {{-- PEMBATALAN PESANAN --}}
        @php
            $pengajuanPembatalan = \Illuminate\Support\Facades\DB::table('permohonan_pembatalan')
                ->where('id_pesanan', $pesanan->id_pesanan)
                ->where('id_user', auth()->user()->id_user)
                ->orderByDesc('tanggal_pengajuan')
                ->first();

            $statusBisaDibatalkan = in_array($pesanan->status_pesanan, [
                'menunggu_pembayaran',
                'dibayar',
                'diproses',
            ]);
        @endphp

        @if ($pengajuanPembatalan)

            <section class="em-card">
                <div class="em-card-body">

                    <h3 class="em-title">
                        <span class="ico">
                            <i class="fa-solid fa-ban"></i>
                        </span>
                        Riwayat Pembatalan Pesanan
                    </h3>

                    @if ($pengajuanPembatalan->status_pembatalan === 'menunggu')
                        <div class="em-cancel-status">
                            <strong>
                                <i class="fa-solid fa-clock"></i>
                                Menunggu Persetujuan Admin
                            </strong>

                            <p>
                                Pengajuan pembatalan kamu sedang diperiksa oleh admin.
                                Pesanan belum dibatalkan sampai admin memberikan keputusan.
                            </p>
                        </div>

                    @elseif ($pengajuanPembatalan->status_pembatalan === 'disetujui')
                        <div class="em-cancel-status approved">
                            <strong>
                                <i class="fa-solid fa-circle-check"></i>
                                Pembatalan Disetujui
                            </strong>

                            <p>
                                Pengajuan pembatalan pesanan kamu telah disetujui oleh admin.
                            </p>
                        </div>

                    @elseif ($pengajuanPembatalan->status_pembatalan === 'ditolak')
                        <div class="em-cancel-status rejected">
                            <strong>
                                <i class="fa-solid fa-circle-xmark"></i>
                                Pembatalan Ditolak
                            </strong>

                            <p>
                                Pengajuan pembatalan pesanan kamu ditolak oleh admin.
                            </p>

                            @if ($pengajuanPembatalan->alasan_penolakan)
                                <p>
                                    <strong>Alasan penolakan:</strong>
                                    {{ $pengajuanPembatalan->alasan_penolakan }}
                                </p>
                            @endif
                        </div>
                    @endif

                    <div class="em-info-row">
                        <span>Alasan Pengajuan</span>
                        <strong>{{ $pengajuanPembatalan->alasan }}</strong>
                    </div>

                    <div class="em-info-row">
                        <span>Keterangan</span>
                        <strong>{{ $pengajuanPembatalan->keterangan ?: '-' }}</strong>
                    </div>

                    <div class="em-info-row">
                        <span>Tanggal Pengajuan</span>
                        <strong>
                            {{ \Illuminate\Support\Carbon::parse($pengajuanPembatalan->tanggal_pengajuan)->format('d M Y, H:i') }}
                        </strong>
                    </div>

                </div>
            </section>

        @elseif ($statusBisaDibatalkan)

            <section class="em-card">
                <div class="em-card-body">

                    <h3 class="em-title">
                        <span class="ico">
                            <i class="fa-solid fa-ban"></i>
                        </span>
                        Pembatalan Pesanan
                    </h3>

                    <p class="em-muted">
                        Jika kamu ingin membatalkan pesanan, silakan ajukan permohonan
                        pembatalan. Admin akan memeriksa dan memberikan keputusan.
                    </p>

                    <div class="em-box em-cancel">

                        <h4>
                            <i class="fa-solid fa-file-circle-exclamation"></i>
                            Form Pengajuan Pembatalan
                        </h4>

                        <form
                            action="{{ route('pesanan-saya.pembatalan.ajukan', $pesanan->id_pesanan) }}"
                            method="POST"
                            onsubmit="event.preventDefault(); const form = this; Swal.fire({
                                title: 'Ajukan Pembatalan Pesanan?',
                                text: 'Apakah kamu yakin ingin mengajukan pembatalan pesanan ini?',
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonText: 'Ya, Ajukan',
                                cancelButtonText: 'Batal',
                                confirmButtonColor: '#dc2626',
                                cancelButtonColor: '#6c757d',
                                reverseButtons: true
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    form.submit();
                                }
                            });"
                            >
                            @csrf

                            <label for="alasan_pembatalan">
                                Alasan Pembatalan
                            </label>

                            <select
                                name="alasan"
                                id="alasan_pembatalan"
                                required
                            >
                                <option value="">Pilih alasan pembatalan</option>

                                <option value="Salah memilih produk"
                                    @selected(old('alasan') === 'Salah memilih produk')>
                                    Salah memilih produk
                                </option>

                                <option value="Ingin mengganti pesanan"
                                    @selected(old('alasan') === 'Ingin mengganti pesanan')>
                                    Ingin mengganti pesanan
                                </option>

                                <option value="Ingin mengubah alamat pengiriman"
                                    @selected(old('alasan') === 'Ingin mengubah alamat pengiriman')>
                                    Ingin mengubah alamat pengiriman
                                </option>

                                <option value="Tidak jadi membeli"
                                    @selected(old('alasan') === 'Tidak jadi membeli')>
                                    Tidak jadi membeli
                                </option>

                                <option value="Metode pembayaran bermasalah"
                                    @selected(old('alasan') === 'Metode pembayaran bermasalah')>
                                    Metode pembayaran bermasalah
                                </option>

                                <option value="Alasan lainnya"
                                    @selected(old('alasan') === 'Alasan lainnya')>
                                    Alasan lainnya
                                </option>
                            </select>

                            @error('alasan')
                                <p class="em-error">{{ $message }}</p>
                            @enderror

                            <label for="keterangan_pembatalan">
                                Keterangan Tambahan (Opsional)
                            </label>

                            <textarea
                                name="keterangan"
                                id="keterangan_pembatalan"
                                maxlength="1000"
                                placeholder="Jelaskan alasan pembatalan secara lebih lengkap..."
                            >{{ old('keterangan') }}</textarea>

                            @error('keterangan')
                                <p class="em-error">{{ $message }}</p>
                            @enderror

                            <button type="submit" class="em-submit">
                                <i class="fa-solid fa-paper-plane"></i>
                                Ajukan Pembatalan
                            </button>

                        </form>
                    </div>

                    <p class="em-note">
                        <i class="fa-solid fa-circle-info"></i>
                        Pengajuan ini belum membatalkan pesanan secara langsung.
                        Pesanan hanya akan dibatalkan setelah disetujui oleh admin.
                    </p>

                </div>
            </section>

        @endif

    </div>
</div>
<script>
function initOrderDetailPage() {
    const page = document.querySelector('.em-detail');

    if (!page || page.dataset.initialized === 'true') {
        return;
    }

    page.dataset.initialized = 'true';

    const form = document.getElementById('formBayarUlang');
    const button = document.getElementById('btnBayarUlang');
    const message = document.getElementById('midtransMessage');

    const statusPesananBadge = document.getElementById('statusPesananBadge');
    const statusPesananIcon = document.getElementById('statusPesananIcon');
    const statusPesananText = document.getElementById('statusPesananText');
    const statusPembayaranText = document.getElementById('statusPembayaranText');

    const urlCekStatus = @json(route('pesanan-saya.cek-status', $pesanan->id_pesanan));

    let posisiScroll = window.scrollY;
    let scrollLockId = null;
    let scrollBehaviorSebelumnya = '';
    let pembayaranSelesai = false;
    let callbackSudahDiproses = false;
    let pollingStatus = null;
    let konfirmasiVerifikasiDitampilkan = false;

    const tombolAwal = button ? button.innerHTML : '';
    function tampilkanHeader() {
        const wadah = document.createElement('div');
        wadah.id = 'emHeaderSementara';
        wadah.style.cssText = 'position:fixed;top:0;left:0;right:0;z-index:1000;';

        let el = document.querySelector('.em-detail');

        // Salin semua bagian layout yang ada di atas konten
        while (el && el !== document.body) {
            let sebelum = el.previousElementSibling;
            const bagian = [];

            while (sebelum) {
                if (!['SCRIPT', 'STYLE', 'LINK'].includes(sebelum.tagName)) {
                    const salinan = sebelum.cloneNode(true);
                    salinan.querySelectorAll('script').forEach(s => s.remove());
                    bagian.unshift(salinan);
                }
                sebelum = sebelum.previousElementSibling;
            }

            wadah.prepend(...bagian);
            el = el.parentElement;
        }

        document.body.appendChild(wadah);
    }

    function lockScroll(y) {
        unlockScroll();

        if (y > 0) tampilkanHeader();

        scrollBehaviorSebelumnya =
            document.documentElement.style.scrollBehavior;

        document.documentElement.style.scrollBehavior = 'auto';

        function jagaScroll() {
            if (window.scrollY !== y) {
                window.scrollTo(0, y);
            }

            scrollLockId = requestAnimationFrame(jagaScroll);
        }

        scrollLockId = requestAnimationFrame(jagaScroll);
    }

    function unlockScroll() {
        document.getElementById('emHeaderSementara')?.remove();

        if (scrollLockId !== null) {
            cancelAnimationFrame(scrollLockId);
            scrollLockId = null;
        }

        document.documentElement.style.scrollBehavior =
            scrollBehaviorSebelumnya;
    }x
   window.emOrderDetailCleanup = function () {
        if (pollingStatus) {
            clearInterval(pollingStatus);
            pollingStatus = null;
        }

        unlockScroll();
    };
    // =====================================
    // SWEETALERT
    // =====================================

    function showMessage(text, type = 'error') {
        if (typeof Swal === 'undefined') {
            alert(text);
            return Promise.resolve();
        }

        return Swal.fire({
            title: type === 'success'
                ? 'Berhasil!'
                : type === 'warning'
                    ? 'Perhatian'
                    : 'Informasi',

            text: text,

            icon: type === 'success'
                ? 'success'
                : type === 'warning'
                    ? 'warning'
                    : 'error',

            confirmButtonText: 'Oke',
            confirmButtonColor: '#2563eb',

            allowOutsideClick: false,
            allowEscapeKey: true,
            heightAuto: false,
            scrollbarPadding: false,
            returnFocus: false,

            customClass: {
                popup: 'em-swal-popup',
                confirmButton: 'em-swal-confirm'
            }
        });
    }

    // =====================================
    // MENGUBAH STATUS DI HALAMAN
    // =====================================

    function updateStatus(data) {

        if (!data || !data.success) return false;

        const statusPesanan = data.status_pesanan;
        const statusPembayaran = data.status_pembayaran;

        // =====================================
        // MEMPERBARUI PROGRESS PESANAN
        // =====================================

        const progressPesanan = {
            'menunggu_pembayaran': 0,
            'dibayar': 0,
            'diproses': 1,
            'dikirim': 2,
            'selesai': 3
        };

        if (statusPesanan && statusPesanan !== 'dibatalkan') {
            const langkahAktif = progressPesanan[statusPesanan];
            const semuaLangkah = document.querySelectorAll('.em-track-step');

            if (langkahAktif !== undefined) {
                semuaLangkah.forEach((step, index) => {
                    step.classList.remove('done', 'current');

                    if (index <= langkahAktif) {
                        step.classList.add('done');
                    }

                    if (index === langkahAktif) {
                        step.classList.add('current');
                    }
                });
            }
        }

        if (statusPesanan && statusPesananText) {

            const labelPesanan = statusPesanan
                .replace(/_/g, ' ')
                .replace(/\b\w/g, huruf => huruf.toUpperCase());

            statusPesananText.textContent = labelPesanan;

            if (statusPesananBadge) {
                statusPesananBadge.classList.remove(
                    'warn',
                    'info',
                    'ship',
                    'ok',
                    'bad'
                );

                if (statusPesanan === 'dibayar') {
                    statusPesananBadge.classList.add('ok');

                    if (statusPesananIcon) {
                        statusPesananIcon.className =
                            'fa-solid fa-circle-check';
                    }

                } else if (statusPesanan === 'menunggu_pembayaran') {
                    statusPesananBadge.classList.add('warn');

                    if (statusPesananIcon) {
                        statusPesananIcon.className =
                            'fa-solid fa-clock';
                    }

                } else if (statusPesanan === 'diproses') {
                    statusPesananBadge.classList.add('info');

                    if (statusPesananIcon) {
                        statusPesananIcon.className =
                            'fa-solid fa-gear';
                    }

                } else if (statusPesanan === 'dikirim') {
                    statusPesananBadge.classList.add('ship');

                    if (statusPesananIcon) {
                        statusPesananIcon.className =
                            'fa-solid fa-truck-fast';
                    }

                } else if (statusPesanan === 'selesai') {
                    statusPesananBadge.classList.add('ok');

                    if (statusPesananIcon) {
                        statusPesananIcon.className =
                            'fa-solid fa-circle-check';
                    }

                } else if (statusPesanan === 'dibatalkan') {
                    statusPesananBadge.classList.add('bad');

                    if (statusPesananIcon) {
                        statusPesananIcon.className =
                            'fa-solid fa-circle-xmark';
                    }
                }
            }
        }

        if (statusPembayaran && statusPembayaranText) {

            const labelPembayaran = statusPembayaran
                .replace(/_/g, ' ')
                .replace(/\b\w/g, huruf => huruf.toUpperCase());

            statusPembayaranText.textContent = labelPembayaran;
        }

        // Jika pembayaran sudah berhasil,
        // hentikan pengecekan dan hilangkan tombol bayar ulang.

        if (
            statusPesanan === 'dibayar' ||
            statusPesanan === 'diproses' ||
            statusPesanan === 'dikirim' ||
            statusPesanan === 'selesai' ||
            statusPembayaran === 'berhasil'
        ) {
            pembayaranSelesai = true;

            if (form) {
                form.style.display = 'none';
            }

            if (message) {
                message.style.display = 'none';
            }

            if (button) {
                button.disabled = true;
                button.innerHTML =
                    '<i class="fa-solid fa-circle-check"></i> Pembayaran Berhasil';
            }

            if (pollingStatus) {
                clearInterval(pollingStatus);
                pollingStatus = null;
            }

            return true;
        }

        return false;
    }

    // =====================================
    // CEK STATUS TERBARU DARI DATABASE
    // =====================================

    async function cekStatusPembayaran() {

        try {

            const response = await fetch(urlCekStatus, {
                method: 'GET',

                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },

                cache: 'no-store'
            });

            if (!response.ok) return false;

            const data = await response.json();

            return updateStatus(data);

        } catch (error) {

            console.error(
                'Gagal mengecek status pembayaran:',
                error
            );

            return false;
        }
    }

    // =====================================
    // POLLING STATUS SETIAP 2 DETIK
    // =====================================

    async function mulaiPollingStatus() {

        if (pollingStatus || pembayaranSelesai) return;

        const sudahBerhasil = await cekStatusPembayaran();

        if (sudahBerhasil || pembayaranSelesai) {

            if (
                sudahBerhasil &&
                callbackSudahDiproses &&
                !konfirmasiVerifikasiDitampilkan
            ) {
                konfirmasiVerifikasiDitampilkan = true;

                await showMessage(
                    'Pembayaran berhasil diverifikasi! Status pesanan kamu sekarang sudah berubah menjadi Dibayar.',
                    'success'
                );
            }

            return;
        }

        pollingStatus = setInterval(async function () {

            const berhasil = await cekStatusPembayaran();

            if (berhasil) {

                clearInterval(pollingStatus);
                pollingStatus = null;

                if (
                    callbackSudahDiproses &&
                    !konfirmasiVerifikasiDitampilkan
                ) {
                    konfirmasiVerifikasiDitampilkan = true;

                    await showMessage(
                        'Pembayaran berhasil diverifikasi! Status pesanan kamu sekarang sudah berubah menjadi Dibayar.',
                        'success'
                    );
                }
            }

        }, 2000);
    }

    // Tetap jalankan pengecekan status meskipun
    // tombol pembayaran tidak tersedia di halaman.

    mulaiPollingStatus();

    // =====================================
    // JIKA TIDAK ADA FORM BAYAR ULANG
    // =====================================

    if (!form || !button) return;

    // =====================================
    // STATUS TOMBOL
    // =====================================

    function resetButton(text = null) {

        button.disabled = false;

        button.innerHTML = text
            ? '<i class="fa-solid fa-credit-card"></i> ' + text
            : tombolAwal;
    }

    // =====================================
    // MEMUAT MIDTRANS SNAP
    // =====================================

    function loadSnap(clientKey, isProduction) {

        return new Promise((resolve, reject) => {

            if (
                window.snap &&
                typeof window.snap.pay === 'function'
            ) {
                resolve();
                return;
            }

            const script = document.createElement('script');

            script.src = isProduction
                ? 'https://app.midtrans.com/snap/snap.js'
                : 'https://app.sandbox.midtrans.com/snap/snap.js';

            script.setAttribute('data-client-key', clientKey);

            script.onload = function () {

                if (
                    window.snap &&
                    typeof window.snap.pay === 'function'
                ) {
                    resolve();
                } else {
                    reject(
                        new Error('Midtrans Snap gagal dimuat.')
                    );
                }
            };

            script.onerror = function () {

                reject(
                    new Error('Tidak dapat memuat Midtrans.')
                );
            };

            document.head.appendChild(script);
        });
    }

    // =====================================
    // PROSES LANJUTKAN PEMBAYARAN
    // =====================================

    form.addEventListener('submit', async function (event) {

        event.preventDefault();

        if (button.disabled || pembayaranSelesai) return;

        posisiScroll = window.scrollY;

        button.blur();
        button.disabled = true;
        button.textContent = 'Menyiapkan Pembayaran...';

        if (message) {
            message.style.display = 'none';
        }

        try {

            const response = await fetch(form.action, {

                method: 'POST',

                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },

                body: new FormData(form)
            });

            const data = await response.json();

            if (!response.ok || !data.success) {

                throw new Error(
                    data.message ||
                    'Gagal menyiapkan pembayaran.'
                );
            }

            if (!data.snap_token || !data.client_key) {

                throw new Error(
                    'Token pembayaran tidak tersedia.'
                );
            }

            await loadSnap(
                data.client_key,
                data.is_production
            );

            posisiScroll = window.scrollY;

            resetButton();

            callbackSudahDiproses = false;
            konfirmasiVerifikasiDitampilkan = false;

            lockScroll(posisiScroll);

            window.snap.pay(data.snap_token, {

                // PEMBAYARAN BERHASIL

                onSuccess: async function () {

                    if (callbackSudahDiproses) return;

                    callbackSudahDiproses = true;

                    await showMessage(
                        'Pembayaran berhasil diterima. Sedang memverifikasi status pesanan...',
                        'success'
                    );

                    // Jangan langsung mengubah database dari browser.
                    // Tunggu webhook Midtrans memperbarui database.

                    unlockScroll();

                    window.scrollTo({
                        top: posisiScroll,
                        left: 0,
                        behavior: 'instant'
                    });

                    mulaiPollingStatus();
                },

                // PEMBAYARAN MENUNGGU

                onPending: async function () {

                    if (callbackSudahDiproses) return;

                    callbackSudahDiproses = true;

                    await showMessage(
                        'Pembayaran masih menunggu konfirmasi. Silakan periksa status pesanan melalui menu Pesanan Saya.',
                        'warning'
                    );

                    unlockScroll();

                    resetButton('Lanjutkan Pembayaran');

                    window.scrollTo({
                        top: posisiScroll,
                        left: 0,
                        behavior: 'instant'
                    });
                },

                // PEMBAYARAN GAGAL

                onError: async function () {

                    if (callbackSudahDiproses) return;

                    callbackSudahDiproses = true;

                    await showMessage(
                        'Pembayaran belum berhasil. Silakan periksa kembali pembayaran Anda.',
                        'error'
                    );

                    unlockScroll();

                    resetButton('Coba Bayar Lagi');

                    window.scrollTo({
                        top: posisiScroll,
                        left: 0,
                        behavior: 'instant'
                    });
                },

                // POPUP DITUTUP

                onClose: async function () {

                    if (callbackSudahDiproses) return;

                    callbackSudahDiproses = true;

                    await showMessage(
                        'Popup pembayaran ditutup. Kamu masih bisa melanjutkan pembayaran melalui halaman Detail Pesanan.',
                        'warning'
                    );

                    unlockScroll();

                    resetButton('Lanjutkan Pembayaran');

                    window.scrollTo({
                        top: posisiScroll,
                        left: 0,
                        behavior: 'instant'
                    });
                }
            });

        } catch (error) {

            console.error('Midtrans Error:', error);

            await showMessage(
                error.message ||
                'Terjadi kesalahan saat menyiapkan pembayaran.',
                'error'
            );

            unlockScroll();

            resetButton('Coba Bayar Lagi');

            window.scrollTo({
                top: posisiScroll,
                left: 0,
                behavior: 'instant'
            });
        }
        });
}

initOrderDetailPage();

if (!window.emOrderDetailNavigationInitialized) {
    window.emOrderDetailNavigationInitialized = true;

    document.addEventListener('livewire:navigated', initOrderDetailPage);

    document.addEventListener('livewire:navigating', function () {
        if (typeof window.emOrderDetailCleanup === 'function') {
            window.emOrderDetailCleanup();
        }
    });
}
</script>
@endsection