@extends('layouts.hut')

@section('title', 'Undian HUT ke-131 BRI Live')
@section('description', 'Laman live undian HUT ke-131 BRI BO Sriwijaya.')

@push('styles')
    <style>
        /* Nonaktifkan efek blur SweetAlert2 pada halaman */
        body.swal2-shown:not(.swal2-no-backdrop),
        body.swal2-blur,
        .swal2-container ~ body {
            filter: none !important;
        }

        body.swal2-shown > :not(.swal2-container) {
            filter: none !important;
        }

        body {
            background: linear-gradient(135deg, var(--bri), #052d70 80%) fixed;
            color: var(--ink);
        }

        .live-shell {
            min-height: 100vh;
            width: min(100%, 1880px);
            margin: 0 auto;
            padding: 16px 18px 28px;
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 18px;
        }

        .live-stage {
            position: relative;
            min-width: 0;
            border-radius: 24px;
            padding: clamp(14px, 2vw, 28px);
            background: #fff;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .live-stage.is-celebrating .live-winner-box {
            animation: liveWinnerPulse 1.2s ease-in-out 2;
            box-shadow: 0 0 0 4px #dceaff, 0 12px 32px #0957c325;
        }

        .live-confetti-layer {
            position: absolute;
            inset: 0;
            overflow: hidden;
            pointer-events: none;
            z-index: 80;
        }

        .live-confetti {
            position: absolute;
            top: -8%;
            width: 14px;
            height: 22px;
            opacity: 0;
            border-radius: 4px;
            animation: liveConfettiFall linear forwards;
            transform-origin: center;
            box-shadow: 0 0 12px rgba(255, 255, 255, 0.14);
        }

        .live-confetti.is-streamer {
            width: 8px;
            height: 32px;
            border-radius: 999px;
        }

        .live-celebrate-ring {
            position: absolute;
            left: 50%;
            top: 43%;
            width: 160px;
            height: 160px;
            margin-left: -80px;
            margin-top: -80px;
            border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, 0.5);
            box-shadow: 0 0 42px rgba(255, 255, 255, 0.18);
            animation: liveCelebrateRing 920ms ease-out forwards;
            pointer-events: none;
            z-index: 3;
        }

        .live-topbar,
        .live-panel-top {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .live-links {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .live-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 14px;
            border-radius: 10px;
            color: var(--bri);
            background: #edf4ff;
            text-decoration: none;
            font-size: .94rem;
            font-weight: 600;
        }

        .live-link.primary { background: var(--bri); color: white; }
        .live-link:hover, .live-table-export:hover { background: #073e91; color: white; }
        .live-copy { color: var(--muted); font-weight: 600; }

        .live-headline {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
            gap: 4px;
            text-align: center;
        }
        .live-headline h1 {
            font-size: clamp(1.4rem, 2.6vw, 2.6rem);
            font-weight: 800;
            letter-spacing: -.03em;
            margin: 0;
        }
        .live-brand-logo {
            display: block;
            width: clamp(112px, 12vw, 176px);
            height: auto;
            object-fit: contain;
        }

        .live-winner-box {
            position: relative;
            z-index: 2;
            width: min(100%, 1120px);
            margin: 22px auto 0;
            border-radius: 20px;
            border: 1px solid var(--line);
            background: #fff;
            box-shadow: 0 8px 24px #063d8610;
            border-top: 4px solid #ed3349;
            padding: 24px;
            text-align: center;
            overflow-wrap: anywhere;
        }

        .live-winner-box.is-batch {
            width: min(100%, 1360px);
        }

        .live-winner-box.is-batch .live-winner-name {
            min-height: auto;
            font-size: clamp(1.9rem, 3.1vw, 3rem);
            margin-bottom: 10px;
        }

        .live-winner-box.is-batch .live-winner-prize {
            font-size: clamp(1rem, 1.8vw, 1.35rem);
        }

        .live-winner-box.is-grandprize .live-winner-badge {
            display: block;
            width: fit-content;
            margin: 0 auto;
            padding: 0;
            border: 0;
            background: transparent;
            box-shadow: none;
            color: var(--bri);
            font-size: clamp(1.35rem, 2.4vw, 2.5rem);
            font-weight: 800;
            letter-spacing: .12em;
            line-height: .92;
        }

        .live-winner-box.is-grandprize .live-winner-badge i {
            display: none;
        }

        .live-winner-box.is-grandprize .live-winner-name {
            margin-top: 12px;
            min-height: clamp(3rem, 5vw, 4rem);
            font-size: clamp(1.75rem, 3.6vw, 3.75rem);
        }

        .live-winner-box.is-grandprize-drawing {
            border-color: var(--bri);
            box-shadow: 0 0 0 5px #e2edff;
            animation: live-grandprize-pulse 1.1s ease-in-out infinite;
        }

        @keyframes live-grandprize-pulse {
            0%, 100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.012);
            }
        }

        .live-winner-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 7px 14px;
            border-radius: 999px;
            background: #eaf2ff;
            color: var(--bri);
            font-size: .82rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .live-winner-name {
            margin: 12px 0 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: clamp(1.75rem, 3.6vw, 3.75rem);
            line-height: 1;
            font-weight: 800;
            letter-spacing: .03em;
            text-transform: uppercase;
            width: 100%;
        }

        .live-winner-prize {
            margin-top: 4px;
            color: var(--bri);
            font-size: clamp(1rem, 1.6vw, 1.5rem);
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .live-winner-meta {
            margin-top: 10px;
            color: var(--muted);
            font-size: 1rem;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .live-batch-results {
            display: none;
            margin-top: 22px;
            text-align: left;
        }

        .live-batch-results.is-visible {
            display: block;
        }

        .live-batch-summary {
            margin-bottom: 12px;
            color: var(--muted);
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .live-batch-table-wrap {
            margin-top: 0;
        }

        .live-modal {
            position: fixed;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 28px;
            background: rgba(7, 6, 16, 0.82);
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity .24s ease, visibility .24s ease;
            z-index: 60;
        }

        .live-modal.is-open {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
            backdrop-filter: blur(16px);
        }

        .live-modal-dialog {
            position: relative;
            width: min(100%, 1320px);
            padding: 10px;
            border-radius: 28px;
            background: var(--bri);
            box-shadow: 0 24px 72px #001d5040;
        }

        .live-modal-close {
            position: absolute;
            right: 22px;
            top: 22px;
            min-width: 52px;
            min-height: 52px;
            border-radius: 16px;
            border: 1px solid rgba(147, 198, 255, 0.28);
            background: white;
            color: var(--ink);
            font-size: 1.4rem;
            cursor: pointer;
            box-shadow: 0 12px 28px rgba(10, 78, 173, 0.2);
        }

        .live-modal-card {
            border-radius: 20px;
            background: white;
            border-top: 4px solid #ed3349;
            max-height: 85vh;
            overflow: auto;
            overflow-wrap: anywhere;
            padding: 32px;
            text-align: center;
        }

        .live-modal-card.is-batch {
            max-height: calc(100vh - 140px);
            overflow: auto;
        }

        .live-modal-card .live-brand-logo {
            width: clamp(96px, 15vh, 144px);
            margin: 0 auto 8px;
        }

        .live-modal-card.is-batch .live-modal-name {
            margin: 0 0 10px;
            font-size: clamp(2.2rem, 4.8vw, 4.8rem);
        }

        .live-modal-card.is-batch .live-modal-prize {
            font-size: clamp(1.2rem, 2.2vw, 2rem);
        }

        .live-modal-card.is-batch .live-modal-meta {
            display: none;
        }

        .live-modal-card.is-batch .live-batch-summary {
            display: block;
        }

        .live-modal-card.is-batch .live-batch-table-wrap {
            max-height: 420px;
            overflow: auto;
            border-radius: 22px;
        }

        .live-modal-card.is-batch .live-batch-table-wrap .live-table thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            background: #eaf2ff;
            backdrop-filter: blur(8px);
        }

        .live-modal-card.is-grandprize .live-winner-badge {
            display: block;
            width: fit-content;
            margin: 0 auto;
            padding: 0;
            border: 0;
            background: transparent;
            box-shadow: none;
            color: var(--bri);
            font-size: clamp(1.4rem, 3vw, 3rem);
            font-weight: 800;
            letter-spacing: .12em;
            line-height: .9;
        }

        .live-modal-card.is-grandprize .live-winner-badge i {
            display: none;
        }

        .live-modal-card.is-grandprize .live-modal-name {
            margin-top: 14px;
            font-size: clamp(2.2rem, 4.7vw, 4.9rem);
            line-height: .95;
        }

        .live-modal-card .live-winner-badge {
            font-size: 1rem;
            padding: 12px 20px;
        }

        .live-modal-name {
            margin: 26px 0 12px;
            font-size: clamp(1.9rem, 5vw, 5rem);
            line-height: .96;
            font-weight: 800;
            text-transform: uppercase;
        }

        .live-modal-prize {
            color: var(--bri);
            font-size: clamp(1.4rem, 2.5vw, 2.4rem);
            font-weight: 800;
            text-transform: uppercase;
        }

        .live-modal-meta {
            margin-top: 18px;
            color: var(--muted);
            font-size: 1.08rem;
            letter-spacing: .05em;
            text-transform: uppercase;
        }

        .live-modal-actions {
            margin-top: 20px;
            display: flex;
            justify-content: center;
        }

        .live-modal-dismiss {
            min-height: 62px;
            padding: 0 30px;
            border-radius: 18px;
            border: 0;
            background: linear-gradient(135deg, #1d9cff 0%, #0f6fe0 52%, #0a4ead 100%);
            color: #fff;
            font-size: 1rem;
            font-weight: 800;
            letter-spacing: .12em;
            text-transform: uppercase;
            cursor: pointer;
            box-shadow: 0 18px 36px rgba(10, 78, 173, 0.3);
        }

        .live-panel {
            border-radius: 20px;
            border: 1px solid var(--line);
            background: var(--paper);
            padding: clamp(16px, 2vw, 26px);
            display: flex;
            flex-direction: column;
            gap: 18px;
            max-width: 1360px;
            width: 100%;
            margin: 22px auto 0;
        }

        .live-panel-title {
            margin: 0;
            font-size: 1.2rem;
            font-weight: 800;
            color: var(--ink);
            text-transform: uppercase;
            letter-spacing: .08em;
        }

        .live-panel-subtitle {
            margin: 8px 0 0;
            color: var(--muted);
        }

        .live-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
        }

        .live-stat {
            border-radius: 12px;
            border: 1px solid var(--line);
            background: white;
            padding: 14px 16px;
        }

        .live-stat span {
            display: block;
            color: var(--muted);
            font-size: .82rem;
            font-weight: 600;
            letter-spacing: .05em;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .live-stat strong {
            font-size: clamp(1.45rem, 2vw, 1.9rem);
            line-height: 1;
            font-weight: 800;
            color: var(--bri);
        }

        .live-form {
            display: grid;
            gap: 14px;
            margin-top: 8px;
        }

        .live-filter-row {
            display: grid;
            grid-template-columns: minmax(0, 1.4fr) minmax(240px, .72fr);
            gap: 14px;
        }

        .live-search {
            width: 100%;
            min-height: 48px;
            border-radius: 12px;
            border: 1px solid #b8cbe3;
            background: white;
            color: var(--ink);
            font-size: 1rem;
            padding: 0 20px;
            outline: none;
        }

        .live-search::placeholder {
            color: var(--muted);
        }

        .live-search:focus {
            box-shadow: 0 0 0 3px #0957c322;
            border-color: var(--bri);
            border-color: var(--muted);
        }

        .live-select {
            width: 100%;
            min-height: 54px;
            border-radius: 12px;
            border: 1px solid #b8cbe3;
            background: white;
            color: var(--bri);
            font-size: 1.1rem;
            font-weight: 800;
            padding: 0 22px;
            outline: none;
        }

        .live-select:focus {
            box-shadow: 0 0 0 3px #0957c322;
            border-color: var(--bri);
        }

        .live-buttons {
            display: grid;
            grid-template-columns: 1fr .78fr;
            gap: 14px;
        }

        .live-btn {
            min-height: 56px;
            border: 0;
            border-radius: 12px;
            font-size: 1.05rem;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
            cursor: pointer;
            transition: transform .18s ease, opacity .18s ease;
        }

        .live-btn:hover {
            transform: translateY(-2px);
        }

        .live-btn-start {
            background: var(--bri);
            color: #fff;
            box-shadow: 0 4px 10px #10345614;
        }

        .live-btn-stop {
            background: var(--red);
            color: #fff;
            box-shadow: 0 4px 10px #10345614;
        }

        .live-btn-approve {
            background: linear-gradient(135deg, #42c76a 0%, #28a745 54%, #1e7e34 100%);
            color: #fff;
            box-shadow: 0 4px 10px #10345614;
        }

        .live-btn-reject {
            background: linear-gradient(135deg, #f75d6c 0%, #dc3545 55%, #b21f2d 100%);
            color: #fff;
            box-shadow: 0 4px 10px #10345614;
        }

        .live-toast-compact {
            width: auto !important;
            min-width: 0 !important;
            max-width: 420px !important;
            border-radius: 14px !important;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.38) !important;
        }

        .live-btn-stop.is-disabled,
        .live-btn:disabled {
            background: #e0e8f3;
            color: #536780;
            cursor: not-allowed;
            pointer-events: none;
            transform: none;
            box-shadow: none;
        }

        .live-status {
            text-align: center;
            color: var(--muted);
            font-size: .98rem;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .live-status strong {
            color: var(--ink);
        }

        .live-table-wrap {
            margin-top: 10px;
            border-radius: 12px;
            border: 1px solid var(--line);
            background: white;
            overflow: auto;
        }

        .live-table-toolbar {
            margin-top: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .live-table-toolbar-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 14px;
            flex-wrap: wrap;
            margin-left: auto;
        }

        .live-table-export {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-height: 54px;
            padding: 0 20px;
            border-radius: 12px;
            border: 1px solid rgba(39, 210, 246, 0.2);
            background: var(--bri);
            color: #fff;
            font-size: .94rem;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
            text-decoration: none;
            box-shadow: 0 4px 10px #10345614;
        }

        .live-table-search {
            width: min(100%, 420px);
            min-height: 54px;
            border-radius: 12px;
            border: 1px solid #b8cbe3;
            background: white;
            color: var(--ink);
            font-size: .98rem;
            padding: 0 18px;
            outline: none;
        }

        .live-table-search::placeholder {
            color: var(--muted);
        }

        .live-table-search:focus {
            box-shadow: 0 0 0 3px #0957c322;
            border-color: var(--bri);
        }

        .live-table-page-size {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            color: var(--muted);
            font-weight: 700;
        }

        .live-table-page-size select {
            min-width: 92px;
            min-height: 54px;
            border-radius: 12px;
            border: 1px solid #b8cbe3;
            background: white;
            color: var(--ink);
            font-size: .98rem;
            padding: 0 14px;
            outline: none;
        }

        .live-table-page-size select:focus {
            box-shadow: 0 0 0 3px #0957c322;
            border-color: var(--bri);
        }

        .live-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 720px;
        }

        .live-table th,
        .live-table td {
            padding: 16px 18px;
            text-align: left;
            border-bottom: 1px solid var(--line);
        }

        .live-table th {
            color: var(--muted);
            font-size: .76rem;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
            background: #eaf2ff;
            white-space: nowrap;
        }

        .live-table td {
            color: var(--ink);
            font-size: .97rem;
        }

        .live-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .live-table-rank {
            width: 90px;
            white-space: nowrap;
            font-weight: 800;
            color: var(--bri);
        }

        .live-table-name {
            font-weight: 800;
        }

        .live-table-subtext {
            color: var(--muted);
            font-size: .88rem;
        }

        .live-table-summary {
            margin-top: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            color: var(--muted);
        }

        .live-table-pagination {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .live-table-pagination button {
            min-width: 44px;
            min-height: 44px;
            border-radius: 14px;
            border: 1px solid #b8cbe3;
            background: white;
            color: var(--ink);
            font-weight: 800;
            cursor: pointer;
            transition: transform .18s ease, background .18s ease, border-color .18s ease, opacity .18s ease;
        }

        .live-table-pagination button:hover {
            transform: translateY(-1px);
        }

        .live-table-pagination button.is-active {
            background: var(--bri);
            border-color: transparent;
            color: #fff;
        }

        .live-table-pagination button:disabled {
            opacity: .42;
            cursor: default;
            transform: none;
        }

        .live-clock {
            color: var(--muted);
            font-size: .92rem;
            letter-spacing: .08em;
        }

        @keyframes liveConfettiFall {
            0% {
                opacity: 0;
                transform: translate3d(0, 0, 0) rotate(0deg) scale(.85);
            }

            8% {
                opacity: 1;
            }

            100% {
                opacity: 1;
                transform: translate3d(var(--confetti-drift, 0px), 118vh, 0) rotate(var(--confetti-spin, 520deg)) scale(1);
            }
        }

        @keyframes liveCelebrateRing {
            0% {
                opacity: .9;
                transform: scale(.3);
            }

            100% {
                opacity: 0;
                transform: scale(3.3);
            }
        }

        @keyframes liveWinnerPulse {
            0%, 100% {
                transform: scale(1);
            }

            25% {
                transform: scale(1.018);
            }

            55% {
                transform: scale(.996);
            }

            75% {
                transform: scale(1.012);
            }
        }

        @media (max-width: 1400px) {
            .live-stage,
            .live-panel {
                min-height: auto;
            }

            .live-winner-box {
                width: 100%;
                margin-top: 20px;
            }

            .live-table {
                min-width: 0;
            }
        }

        @media (max-width: 600px) {
            .live-shell { padding: 8px; }
            .live-stage { border-radius: 16px; padding: 12px; }
            .live-link { font-size: .8rem; padding: 10px; }
            .live-winner-box, .live-panel { padding: 18px 12px; }
            .live-winner-name, .live-modal-name { overflow-wrap: anywhere; }
        }

        @media (max-width: 960px) {
            .live-stage {
                min-height: auto;
            }

            .live-panel-top,
            .live-topbar {
                flex-direction: column;
                align-items: flex-start;
            }

            .live-stats { gap: 6px; }
            .live-stat { padding: 10px 4px; text-align: center; }
            .live-stat span { font-size: .75rem; letter-spacing: 0; text-transform: none; }
            .live-topbar { align-items: center; gap: 8px; }
            .live-links { justify-content: center; gap: 6px; }
            .live-modal-dialog { padding: 6px; }
            .live-buttons,
            .live-filter-row {
                grid-template-columns: minmax(0, 1fr);
            }

            .live-table-toolbar,
            .live-table-summary {
                align-items: stretch;
            }

            .live-table-search {
                width: 100%;
            }

            .live-table {
                min-width: 640px;
            }

            .live-modal {
                padding: 18px;
            }

            .live-modal-card {
                padding: 26px 20px 24px;
            }

            .live-modal-meta {
                font-size: .92rem;
                letter-spacing: .1em;
            }
        }

        /* Hasil Doorprize menggunakan seluruh layar, hanya tabel yang bergulir. */
        .live-modal.is-doorprize { padding: 0; }
        .is-doorprize .live-modal-dialog {
            width: 100%;
            height: 100%;
            padding: 0;
            border-radius: 0;
        }
        .is-doorprize .live-modal-card.is-batch {
            box-sizing: border-box;
            display: grid;
            grid-template-columns: auto minmax(0, 1fr) auto;
            grid-template-rows: auto minmax(0, 1fr) auto;
            gap: 8px 14px;
            height: 100%;
            max-height: none;
            overflow: hidden;
            padding: 8px clamp(8px, 1.5vw, 28px);
            border-radius: 0;
        }
        .is-doorprize .live-modal-card .live-brand-logo { width: clamp(38px, 6vh, 64px); margin: 0; }
        .is-doorprize .live-winner-badge,
        .is-doorprize .live-modal-card.is-batch .live-batch-summary,
        .is-doorprize td:last-child .live-table-subtext { display: none; }
        .is-doorprize .live-modal-card.is-batch .live-modal-name {
            align-self: center;
            margin: 0;
            text-align: left;
            font-size: clamp(1rem, 2vw, 2rem);
            line-height: 1.15;
        }
        .is-doorprize .live-modal-card.is-batch .live-modal-prize {
            align-self: center;
            font-size: clamp(.8rem, 1.2vw, 1.25rem);
        }
        .is-doorprize .live-batch-results,
        .is-doorprize .live-modal-actions {
            grid-column: 1 / -1;
            min-height: 0;
            min-width: 0;
            margin-top: 0 !important;
        }
        .is-doorprize .live-modal-card.is-batch .live-batch-table-wrap {
            box-sizing: border-box;
            height: 100%;
            max-height: none;
            margin: 0;
            border-radius: 10px;
        }
        .is-doorprize .live-table { table-layout: fixed; min-width: 0; }
        .is-doorprize .live-table :is(th, td) {
            white-space: normal;
            overflow-wrap: anywhere;
            padding: 6px 10px;
            line-height: 1.2;
        }
        .is-doorprize .live-table th:nth-child(1) { width: 84px; }
        .is-doorprize .live-table th:nth-child(2) { width: 110px; }
        .is-doorprize .live-table th:last-child { width: 34%; }
        .is-doorprize .live-table tbody tr:nth-child(even) { background: #f5f9ff; }
        .is-doorprize td:nth-child(3) .live-table-name {
            display: inline;
            font-size: clamp(1rem, 1.18vw, 1.4rem);
        }
        .is-doorprize td:nth-child(3) .live-table-subtext { display: inline; margin-left: .6em; }
        .is-doorprize .live-btn { min-height: 44px; padding: 8px !important; font-size: .9rem; }

        @media (max-width: 760px) {
            .is-doorprize .live-modal-card.is-batch { grid-template-columns: 3fr 2fr; gap: 6px; }
            .is-doorprize .live-modal-card .live-brand-logo { display: none; }
            .is-doorprize .live-modal-card.is-batch .live-modal-prize { text-align: right; }
            .is-doorprize .live-table :is(th, td) { padding: 6px 3px; font-size: .8rem; }
            .is-doorprize .live-table th { font-size: .65rem; letter-spacing: 0; }
            .is-doorprize .live-table th:nth-child(1) { width: 52px; }
            .is-doorprize .live-table th:nth-child(2) { width: 50px; }
            .is-doorprize .live-table th:last-child { width: 28%; }
            .is-doorprize td:nth-child(3) .live-table-name { font-size: .9rem; }
            .is-doorprize td:nth-child(3) .live-table-subtext { display: block; margin: 0; font-size: .75rem; }
            .is-doorprize .live-btn { font-size: .75rem; }
        }
    </style>
@endpush

@section('content')
    @php
        $winner = session('undian_winner');
        $winnerMode = $winner['mode'] ?? 'single';
        $winnerBatchItems = collect($winner['items'] ?? []);
        $isBatchWinner = $winnerMode === 'batch' && $winnerBatchItems->isNotEmpty();
        $batchWinnerKategori = $winner['kategori'] ?? 'Hadiah Batch';
        $singleWinnerKategori = $winner['kategori'] ?? $recentWinner?->hadiah?->kategori ?? null;
        $normalizedSingleWinnerKategori = \Illuminate\Support\Str::of((string) $singleWinnerKategori)->lower()->squish()->value();
        $isGrandPrizeWinner = in_array($normalizedSingleWinnerKategori, ['hadiah besar', 'grand prize', 'grandprize'], true);
        $displayWinnerName = $isBatchWinner
            ? 'Undian ' . $batchWinnerKategori
            : ($winner['peserta'] ?? $recentWinner?->peserta?->nama ?? 'Menunggu undian');
        $displayWinnerPn = $isBatchWinner
            ? ($winnerBatchItems->count() . ' pemenang terpilih')
            : ($winner['pn'] ?? $recentWinner?->peserta?->pn ?? 'Peserta siap diundi');
        $displayWinnerJabatan = $isBatchWinner
            ? null
            : ($winner['jabatan'] ?? $recentWinner?->peserta?->jabatan ?? 'Jabatan belum diisi');
        $displayWinnerUnitKerja = $isBatchWinner
            ? null
            : ($winner['uker'] ?? $recentWinner?->peserta?->unit_kerja ?? 'Unit kerja belum diisi');
        $displayWinnerHadiah = $isBatchWinner
            ? ($winnerBatchItems->count() . ' Penerima')
            : ($winner['hadiah'] ?? $recentWinner?->hadiah?->nama_hadiah ?? 'Silakan pilih hadiah');
        $displayWinnerRound = $isBatchWinner
            ? ($winner['undian_ke_selesai'] ?? null)
            : ($winner['undian_ke'] ?? $recentWinner?->undian_ke ?? null);
        $displayWinnerBadge = $isBatchWinner
            ? 'Hasil ' . $batchWinnerKategori
            : ($isGrandPrizeWinner ? 'GrandPrize' : ($displayWinnerRound ? 'Pemenang Undian ke-' . $displayWinnerRound : 'Siap Diundi'));
        $displayWinnerMeta = $isBatchWinner
            ? ('Undian #' . ($winner['undian_ke_mulai'] ?? '-') . ' sampai #' . ($winner['undian_ke_selesai'] ?? '-') . ' | Tutup modal untuk lanjut undian berikutnya')
            : (($displayWinnerPn ?: 'Peserta siap diundi') . ' | ' . ($displayWinnerJabatan ?: 'Jabatan belum diisi') . ' | ' . ($displayWinnerUnitKerja ?: 'Unit kerja belum diisi'));
        if (!$isBatchWinner && !$displayWinnerRound) {
            $displayWinnerMeta = '';
        }
        $shouldCelebrate = (bool) session()->has('undian_winner');
        $pemenangTerbaruJson = $pemenangTerbaru
            ->map(function ($item) {
                return [
                    'undian_ke' => $item->undian_ke,
                    'no_hadiah' => $item->hadiah?->no_urut ?: '-',
                    'nama' => $item->peserta?->nama ?: '-',
                    'pn' => $item->peserta?->pn ?: 'PN tidak tersedia',
                    'hadiah' => $item->hadiah?->nama_hadiah ?: '-',
                    'kategori' => $item->hadiah?->kategori ?: 'Tanpa kategori',
                ];
            })
            ->values();
        $pesertaPoolJson = $pesertaPool
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'nama' => $item->nama,
                    'pn' => $item->pn ?: 'PN tidak tersedia',
                    'uker' => $item->unit_kerja ?: 'Unit kerja belum diisi',
                    'jabatan' => $item->jabatan ?: 'Jabatan belum diisi',
                ];
            })
            ->values();

        $presetWinnersJson = $presetWinners
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'peserta_undi_id' => $item->peserta_undi_id,
                    'hadiah_undi_id' => $item->hadiah_undi_id,
                    'peserta' => $item->peserta ? [
                        'id' => $item->peserta->id,
                        'nama' => $item->peserta->nama,
                        'pn' => $item->peserta->pn ?: 'PN tidak tersedia',
                        'uker' => $item->peserta->unit_kerja ?: 'Unit kerja belum diisi',
                        'jabatan' => $item->peserta->jabatan ?: 'Jabatan belum diisi',
                    ] : null,
                    'hadiah' => $item->hadiah ? [
                        'id' => $item->hadiah->id,
                        'nama_hadiah' => $item->hadiah->nama_hadiah,
                        'kategori' => $item->hadiah->kategori ?: 'Tanpa kategori',
                    ] : null,
                ];
            })
            ->values();
    @endphp

    <main class="live-shell">
        <section class="live-stage" id="liveStage" data-should-celebrate="{{ $shouldCelebrate ? '1' : '0' }}">
            <div class="live-confetti-layer" id="liveConfettiLayer" aria-hidden="true"></div>
            <div class="live-topbar">
                <div class="live-links">
                    <a class="live-link primary" href="{{ route('bcf.undian.index') }}"><i class="fa-solid fa-table-columns"></i> Dashboard Undian</a>
                    <a class="live-link" href="{{ route('bcf.registrasi.admin') }}"><i class="fa-solid fa-shield-halved"></i> Portal Admin</a>
                    <a class="live-link" href="{{ route('bcf.undian.settings') }}"><i class="fa-solid fa-gear" aria-hidden="true"></i> Pengaturan Undian</a>
                </div>
                <div class="live-copy">BO Palembang Sriwijaya</div>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger mt-3" role="alert">{{ $errors->first() }}</div>
            @endif
            <div class="live-headline">
                <img class="live-brand-logo" src="@include('bcf.logo-uri')" alt="Logo HUT ke-131 BRI">
                <h1>Undian HUT 131 BRI</h1>
            </div>

            <div class="live-winner-box {{ $isBatchWinner ? 'is-batch' : '' }} {{ $isGrandPrizeWinner ? 'is-grandprize' : '' }}" id="liveWinnerBox">
                <div class="live-winner-badge" id="liveWinnerBadge">
                    <i class="fa-solid fa-star"></i>
                    {{ $displayWinnerBadge }}
                </div>
                <div class="live-winner-name" id="liveWinnerName">{{ $displayWinnerName }}</div>
                <div class="live-winner-prize" id="liveWinnerPrize">{{ $displayWinnerHadiah }}</div>
                <div class="live-winner-meta" id="liveWinnerMeta">{{ $displayWinnerMeta }}</div>
                <div class="live-batch-results {{ $isBatchWinner ? 'is-visible' : '' }}" id="liveBatchResults">
                    <div class="live-batch-summary">{{ $winnerBatchItems->count() }} pemenang menerima seluruh item {{ $batchWinnerKategori }}</div>
                    <div class="live-table-wrap live-batch-table-wrap">
                        <table class="live-table">
                            <thead>
                                <tr>
                                    <th>No Undian</th>
                                    <th>No Hadiah</th>
                                    <th>Nama Peserta</th>
                                    <th>Hadiah</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($winnerBatchItems as $batchItem)
                                    <tr>
                                        <td class="live-table-rank">#{{ $batchItem['undian_ke'] ?? '-' }}</td>
                                        <td class="live-table-rank">{{ $batchItem['no_hadiah'] ?? '-' }}</td>
                                        <td>
                                            <div class="live-table-name">{{ $batchItem['peserta'] ?? '-' }}</div>
                                            <div class="live-table-subtext">{{ $batchItem['pn'] ?: 'PN tidak tersedia' }}</div>
                                        </td>
                                        <td>
                                            <div class="live-table-name">{{ $batchItem['hadiah'] ?? '-' }}</div>
                                            <div class="live-table-subtext">{{ $batchItem['kategori'] ?: 'Tanpa kategori' }}</div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="live-panel">
                <div class="live-panel-top">
                    <div>
                        <h2 class="live-panel-title">Panel Kontrol Undian</h2>
                        <p class="live-panel-subtitle">Pilih hadiah atau kategori, lalu mulai undian.</p>
                    </div>
                    <div class="live-clock" id="liveClock">{{ now()->format('d M Y H:i:s') }}</div>
                </div>

                <div class="live-stats">
                    <article class="live-stat">
                        <span>Peserta Siap</span>
                        <strong>{{ $pesertaTersedia }}</strong>
                    </article>
                    <article class="live-stat">
                        <span>Hadiah Aktif</span>
                        <strong>{{ $hadiahTersedia->count() }}</strong>
                    </article>
                    <article class="live-stat">
                        <span>Total Pemenang</span>
                        <strong>{{ $dashboard['total_pemenang'] }}</strong>
                    </article>
                </div>

                <form class="live-form" method="POST" action="{{ route('bcf.undian.draw') }}" id="liveDrawForm">
                    @csrf
                    <input type="hidden" name="redirect_to" value="live">
                    <input type="hidden" name="peserta_undi_id" id="liveSelectedParticipantId" value="">
                    <input type="hidden" name="batch_assignments" id="liveBatchAssignments" value="">
                    <input type="hidden" name="suppress_result_modal" value="1">
                    <div class="live-filter-row">
                        <input class="live-search" type="text" id="liveHadiahSearch" placeholder="Cari nama hadiah...">
                        <select class="live-search" id="liveHadiahCategory" name="hadiah_kategori">
                            <option value="">Semua kategori</option>
                            @foreach ($categoryModes as $category)
                                <option value="{{ $category['name'] }}" data-mode="{{ $category['mode'] }}" data-stock="{{ $category['stock'] }}">{{ $category['name'] }}{{ $category['mode'] === 'category' ? ' (semua hadiah)' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <select class="live-select" name="hadiah_undi_id" id="liveHadiahSelect">
                        <option value="">-- Pilih Hadiah --</option>
                        @foreach ($hadiahTersedia as $item)
                            <option value="{{ $item->id }}" data-prize-name="{{ $item->nama_hadiah }}" data-kategori="{{ $item->kategori ?? '' }}" data-stock="{{ $item->stock_sisa }}" data-no-hadiah="{{ $item->no_urut ?: '' }}">{{ $item->nama_hadiah }}{{ $item->kategori ? ' - ' . $item->kategori : '' }} ({{ $item->stock_sisa }} tersisa)</option>
                        @endforeach
                    </select>

                    <input type="hidden" id="liveDrawMode" name="draw_mode" value="single">
                    <div class="small fw-semibold">
                        <span id="liveModeHint" role="status"></span>
                        <a id="liveModeSettings" href="{{ route('bcf.undian.settings') }}" hidden>Atur mode undian</a>
                    </div>
                    <div class="live-buttons">
                        <button class="live-btn live-btn-start" type="button" id="liveStartButton" disabled><i class="fa-solid fa-dice"></i> <span id="liveStartLabel">Mulai Undi</span></button>
                        <button class="live-btn live-btn-stop is-disabled" type="button" id="liveStopButton"><i class="fa-solid fa-stop"></i> Stop</button>
                    </div>

                    <div class="live-status"><strong>{{ $pesertaTersedia }}</strong> peserta tersedia • <strong>{{ $dashboard['total_pemenang'] }}</strong> pemenang tercatat</div>
                </form>

                <div>
                    <h3 class="live-panel-title" style="font-size:1rem;">Pemenang Terbaru</h3>
                    <div class="live-table-toolbar">
                        <input class="live-table-search" type="text" id="liveWinnerSearch" placeholder="Cari nama pemenang, PN, hadiah, atau kategori...">
                        <div class="live-table-toolbar-actions">
                            <a class="live-table-export" href="{{ route('bcf.undian.rekap.export') }}">
                                <i class="fa-solid fa-file-excel"></i>
                                Export Excel
                            </a>
                            <label class="live-table-page-size">
                                <span>Baris per halaman</span>
                                <select id="liveWinnerPageSize">
                                    <option value="5">5</option>
                                    <option value="10" selected>10</option>
                                    <option value="15">15</option>
                                    <option value="20">20</option>
                                </select>
                            </label>
                        </div>
                    </div>
                    <div class="live-table-wrap">
                        <table class="live-table">
                            <thead>
                                <tr>
                                    <th>No Undian</th>
                                    <th>No Hadiah</th>
                                    <th>Nama Peserta</th>
                                    <th>Hadiah</th>
                                </tr>
                            </thead>
                            <tbody id="liveWinnerTableBody"></tbody>
                        </table>
                    </div>
                    <div class="live-table-summary">
                        <div id="liveWinnerSummary">Menampilkan 0 data</div>
                        <div class="live-table-pagination" id="liveWinnerPagination"></div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <div class="live-modal" id="liveWinnerModal" aria-hidden="true">
        <div class="live-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="liveWinnerModalTitle">
            <button class="live-modal-close" type="button" id="liveWinnerModalClose" aria-label="Tutup pop up hasil undian" style="display: none;">&times;</button>
            <div class="live-modal-card {{ $isBatchWinner ? 'is-batch' : '' }} {{ $isGrandPrizeWinner ? 'is-grandprize' : '' }}" id="liveWinnerModalCard">
                <img class="live-brand-logo" src="@include('bcf.logo-uri')" alt="Logo HUT ke-131 BRI BO Sriwijaya">
                @if (! $isBatchWinner)
                    <div class="live-winner-badge" id="liveWinnerModalTitle">
                        <i class="fa-solid fa-crown"></i>
                        {{ $displayWinnerBadge }}
                    </div>
                @endif
                <div class="live-modal-name" id="liveWinnerModalName">{{ $displayWinnerName }}</div>
                <div class="live-modal-prize" id="liveWinnerModalPrize">{{ $displayWinnerHadiah }}</div>
                <div class="live-modal-meta" id="liveWinnerModalMeta">{{ $displayWinnerMeta }}</div>
                <div class="live-batch-results {{ $isBatchWinner ? 'is-visible' : '' }}" id="liveWinnerModalBatchResults">
                    <div class="live-batch-summary" id="liveWinnerModalBatchSummary">{{ $winnerBatchItems->count() }} pemenang menerima seluruh item {{ $batchWinnerKategori }}</div>
                    <div class="live-table-wrap live-batch-table-wrap">
                        <table class="live-table">
                            <thead>
                                <tr>
                                    <th>Urutan</th>
                                    <th>No Hadiah</th>
                                    <th>Nama Peserta</th>
                                    <th>Hadiah</th>
                                </tr>
                            </thead>
                            <tbody id="liveWinnerModalBatchTableBody">
                                @foreach ($winnerBatchItems as $batchItem)
                                    <tr>
                                        <td class="live-table-rank">#{{ $batchItem['undian_ke'] ?? '-' }}</td>
                                        <td class="live-table-rank">{{ $batchItem['no_hadiah'] ?? '-' }}</td>
                                        <td>
                                            <div class="live-table-name">{{ $batchItem['peserta'] ?? '-' }}</div>
                                            <div class="live-table-subtext">{{ $batchItem['pn'] ?: 'PN tidak tersedia' }}</div>
                                        </td>
                                        <td>
                                            <div class="live-table-name">{{ $batchItem['hadiah'] ?? '-' }}</div>
                                            <div class="live-table-subtext">{{ $batchItem['kategori'] ?: 'Tanpa kategori' }}</div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="live-modal-actions" style="display: flex; gap: 12px; justify-content: center; width: 100%; margin-top: 24px;">
                    <button class="live-btn live-btn-approve" type="button" id="liveWinnerModalApprove" style="flex: 1; margin: 0; padding: 14px; text-shadow: none;"><i class="fa-solid fa-check"></i> Setujui / Sah</button>
                    <button class="live-btn live-btn-reject" type="button" id="liveWinnerModalReject" style="flex: 1; margin: 0; padding: 14px; text-shadow: none;"><i class="fa-solid fa-xmark"></i> Batal / Gugurkan</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @include('bcf.undian-reject')
    <script>
        (() => {
            const pool = @json($pesertaPoolJson);
            const presetWinners = @json($presetWinnersJson);

            const getPresetWinnerForSelectedHadiah = () => {
                const selectedHadiahId = Number(hadiahSelect?.value);
                if (!selectedHadiahId) return null;

                const preset = presetWinners.find(p => {
                    if (Number(p.hadiah_undi_id) !== selectedHadiahId || !p.peserta) return false;
                    return pool.some(item => Number(item.id) === Number(p.peserta.id));
                });
                if (!preset) return null;

                return pool.find(item => Number(item.id) === Number(preset.peserta.id)) || preset.peserta;
            };
            const initialShouldCelebrate = @json($shouldCelebrate);
            const isInitialBatchWinner = @json($isBatchWinner);
            let isServerResultModal = initialShouldCelebrate;
            const drawMode = document.getElementById('liveDrawMode');
            const modeHint = document.getElementById('liveModeHint');
            const modeSettings = document.getElementById('liveModeSettings');
            const startLabel = document.getElementById('liveStartLabel');
            const winnerName = document.getElementById('liveWinnerName');
            const winnerPrize = document.getElementById('liveWinnerPrize');
            const winnerMeta = document.getElementById('liveWinnerMeta');
            const winnerBadge = document.getElementById('liveWinnerBadge');
            const winnerBox = document.getElementById('liveWinnerBox');
            const liveStage = document.getElementById('liveStage');
            const confettiLayer = document.getElementById('liveConfettiLayer');
            const winnerModal = document.getElementById('liveWinnerModal');
            const winnerModalClose = document.getElementById('liveWinnerModalClose');
            const winnerModalApprove = document.getElementById('liveWinnerModalApprove');
            const winnerModalReject = document.getElementById('liveWinnerModalReject');
            const currentWinnerIds = @json($winner['ids'] ?? (!empty($winner['id']) ? [$winner['id']] : []));
            const winnerModalCard = document.getElementById('liveWinnerModalCard');
            const winnerModalName = document.getElementById('liveWinnerModalName');
            const winnerModalPrize = document.getElementById('liveWinnerModalPrize');
            const winnerModalMeta = document.getElementById('liveWinnerModalMeta');
            const batchResults = document.getElementById('liveBatchResults');
            const modalBatchResults = document.getElementById('liveWinnerModalBatchResults');
            const modalBatchSummary = document.getElementById('liveWinnerModalBatchSummary');
            const modalBatchTableBody = document.getElementById('liveWinnerModalBatchTableBody');
            const startButton = document.getElementById('liveStartButton');
            const stopButton = document.getElementById('liveStopButton');
            const form = document.getElementById('liveDrawForm');
            const selectedParticipantInput = document.getElementById('liveSelectedParticipantId');
            const batchAssignmentsInput = document.getElementById('liveBatchAssignments');
            const hadiahSelect = document.getElementById('liveHadiahSelect');
            const hadiahSearch = document.getElementById('liveHadiahSearch');
            const hadiahCategory = document.getElementById('liveHadiahCategory');
            const winnerSearch = document.getElementById('liveWinnerSearch');
            const winnerPageSize = document.getElementById('liveWinnerPageSize');
            const winnerTableBody = document.getElementById('liveWinnerTableBody');
            const winnerSummary = document.getElementById('liveWinnerSummary');
            const winnerPagination = document.getElementById('liveWinnerPagination');
            const clock = document.getElementById('liveClock');
            const winnerRows = @json($pemenangTerbaruJson);
            const hadiahOptions = Array.from(hadiahSelect.options).map((option) => ({
                value: option.value,
                label: option.textContent,
                prizeName: option.dataset.prizeName,
                kategori: option.dataset.kategori || '',
                stock: Number(option.dataset.stock || 0),
                noHadiah: option.dataset.noHadiah || '',
            }));

            let spinTimer = null;
            let grandPrizeStopTimer = null;
            let currentDrawParticipant = null;
            let pendingBatchAssignments = [];
            let isSavingWinner = false;
            let isGrandPrizeStopping = false;
            let winnerCurrentPage = 1;
            const normalizeCategoryValue = (value) => String(value || '')
                .toLowerCase()
                .replace(/\s+/g, ' ')
                .trim();
            const isDoorprize = category => ['doorprize', 'door prize'].includes(normalizeCategoryValue(category));
            const selectedMode = () => hadiahCategory.selectedOptions[0]?.dataset.mode || 'single';
            const hasSelectedHadiah = () => String(hadiahSelect?.value || '').trim() !== '';
            const selectedHadiahOption = () => hadiahOptions.find((hadiah) => String(hadiah.value) === String(hadiahSelect?.value || '')) || null;
            const isGrandPrizeSelection = () => ['hadiah besar', 'grand prize', 'grandprize'].includes(
                normalizeCategoryValue(hadiahCategory?.value || selectedHadiahOption()?.kategori)
            );
            const isPerItemBatchSelection = () => {
                const hadiah = selectedHadiahOption();

                return selectedMode() === 'item' && (hadiah?.stock || 0) > 1;
            };
            const isBatchSelection = () => selectedMode() === 'category' || isPerItemBatchSelection();
            const currentBatchCategoryLabel = () => {
                if (isPerItemBatchSelection()) {
                    return selectedHadiahOption()?.label.replace(/\s*\(\d+\s+tersisa\)\s*$/, '') || 'Hadiah terpilih';
                }

                const value = String(hadiahCategory?.value || '').replace(/\s+/g, ' ').trim();
                return value === '' ? 'Hadiah Batch' : value;
            };
            const shuffle = (items) => {
                const shuffledItems = [...items];

                for (let index = shuffledItems.length - 1; index > 0; index -= 1) {
                    const randomIndex = Math.floor(Math.random() * (index + 1));
                    [shuffledItems[index], shuffledItems[randomIndex]] = [shuffledItems[randomIndex], shuffledItems[index]];
                }

                return shuffledItems;
            };
            const getBatchPrizeSlots = () => {
                const selectedCategory = normalizeCategoryValue(hadiahCategory?.value);

                if (isPerItemBatchSelection()) {
                    const hadiah = selectedHadiahOption();

                    return Array.from({ length: Math.max(0, hadiah.stock) }, () => hadiah);
                }

                return hadiahOptions.flatMap((hadiah) => {
                    if (!hadiah.value || normalizeCategoryValue(hadiah.kategori) !== selectedCategory) {
                        return [];
                    }

                    return Array.from({ length: Math.max(0, hadiah.stock) }, () => hadiah);
                });
            };
            const createBatchAssignments = () => {
                const prizeSlots = getBatchPrizeSlots();

                if (prizeSlots.length === 0 || pool.length < prizeSlots.length) {
                    return [];
                }

                let remainingPool = [...pool];
                const assignments = [];

                // First pass: assign preset winners
                const assignedPresetIds = new Set();
                prizeSlots.forEach((prize) => {
                    const prizeId = Number(prize.value);
                    const preset = presetWinners.find(p => {
                        if (Number(p.hadiah_undi_id) !== prizeId || !p.peserta || assignedPresetIds.has(p.id)) return false;
                        return remainingPool.some(item => Number(item.id) === Number(p.peserta.id));
                    });
                    if (preset && preset.peserta) {
                        const poolIdx = remainingPool.findIndex(p => Number(p.id) === Number(preset.peserta.id));
                        if (poolIdx !== -1) {
                            assignedPresetIds.add(preset.id);
                            const participant = remainingPool.splice(poolIdx, 1)[0];
                            assignments.push({
                                peserta_undi_id: participant.id,
                                hadiah_undi_id: prizeId,
                                participant,
                                hadiah: prize,
                            });
                            return;
                        }
                    }
                    assignments.push({
                        peserta_undi_id: null,
                        hadiah_undi_id: prizeId,
                        participant: null,
                        hadiah: prize,
                    });
                });

                // Second pass: fill in the remaining slots randomly
                const shuffledRemaining = shuffle(remainingPool);
                assignments.forEach((assignment) => {
                    if (assignment.participant === null) {
                        const randomParticipant = shuffledRemaining.shift();
                        if (randomParticipant) {
                            assignment.peserta_undi_id = randomParticipant.id;
                            assignment.participant = randomParticipant;
                        }
                    }
                });

                if (assignments.some(a => !a.participant)) {
                    return [];
                }

                return assignments;
            };

            const updateClock = () => {
                clock.textContent = new Date().toLocaleString('id-ID', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                });
            };

            const resetWinnerDisplay = () => {
                if (winnerBadge) {
                    winnerBadge.innerHTML = '<i class="fa-solid fa-star"></i> Siap Diundi';
                }

                winnerBox?.classList.remove('is-batch');
                winnerBox?.classList.remove('is-grandprize');
                winnerModalCard?.classList.remove('is-batch');
                winnerModalCard?.classList.remove('is-grandprize');
                batchResults?.classList.remove('is-visible');
                modalBatchResults?.classList.remove('is-visible');
                winnerName.textContent = 'Menunggu undian';
                winnerPrize.textContent = 'Silakan pilih hadiah';
                winnerMeta.textContent = '';
                if (winnerModalName) {
                    winnerModalName.textContent = 'Menunggu undian';
                }
                if (winnerModalPrize) {
                    winnerModalPrize.textContent = 'Silakan pilih hadiah';
                }
                if (winnerModalMeta) {
                    winnerModalMeta.textContent = '';
                }
            };

            const openWinnerModal = (batchCategory = '') => {
                if (!winnerModal) {
                    return;
                }

                const doorprize = isDoorprize(batchCategory);
                winnerModal.classList.toggle('is-doorprize', doorprize);
                if (doorprize) {
                    modalBatchTableBody.closest('.live-batch-table-wrap').scrollTop = 0;
                }
                winnerModal.classList.add('is-open');
                winnerModal.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
            };

            const closeWinnerModal = () => {
                if (!winnerModal) {
                    return;
                }

                winnerModal.classList.remove('is-open');
                winnerModal.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';

                if (isServerResultModal) {
                    resetWinnerDisplay();
                }
            };

            const randomParticipant = () => pool[Math.floor(Math.random() * pool.length)];

            const filteredWinnerRows = () => {
                const keyword = String(winnerSearch?.value || '').trim().toLowerCase();

                if (keyword === '') {
                    return winnerRows;
                }

                return winnerRows.filter((item) => {
                    return [
                        '#' + item.undian_ke,
                        item.no_hadiah,
                        item.nama,
                        item.pn,
                        item.hadiah,
                        item.kategori,
                    ].some((value) => String(value || '').toLowerCase().includes(keyword));
                });
            };

            const renderWinnerTable = () => {
                if (!winnerTableBody || !winnerSummary || !winnerPagination || !winnerPageSize) {
                    return;
                }

                const rows = filteredWinnerRows();
                const pageSize = Math.max(1, parseInt(winnerPageSize.value, 10) || 10);
                const totalRows = rows.length;
                const totalPages = Math.max(1, Math.ceil(totalRows / pageSize));

                if (winnerCurrentPage > totalPages) {
                    winnerCurrentPage = totalPages;
                }

                const startIndex = (winnerCurrentPage - 1) * pageSize;
                const endIndex = Math.min(startIndex + pageSize, totalRows);
                const pageRows = rows.slice(startIndex, endIndex);

                winnerTableBody.innerHTML = '';

                if (!pageRows.length) {
                    winnerTableBody.innerHTML = `
                        <tr>
                            <td colspan="4">
                                <div class="live-table-name">Data tidak ditemukan</div>
                                <div class="live-table-subtext">Coba ubah kata kunci pencarian rekap pemenang.</div>
                            </td>
                        </tr>
                    `;
                } else {
                    pageRows.forEach((item) => {
                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td class="live-table-rank">#${item.undian_ke}</td>
                            <td class="live-table-rank">${item.no_hadiah ?? '-'}</td>
                            <td>
                                <div class="live-table-name">${item.nama}</div>
                                <div class="live-table-subtext">${item.pn}</div>
                            </td>
                            <td>
                                <div class="live-table-name">${item.hadiah}</div>
                                <div class="live-table-subtext">${item.kategori}</div>
                            </td>
                        `;
                        winnerTableBody.appendChild(row);
                    });
                }

                if (!totalRows) {
                    winnerSummary.textContent = 'Menampilkan 0 dari 0 data pemenang';
                } else {
                    winnerSummary.textContent = `Menampilkan ${startIndex + 1}-${endIndex} dari ${totalRows} data pemenang`;
                }

                winnerPagination.innerHTML = '';

                const previousButton = document.createElement('button');
                previousButton.type = 'button';
                previousButton.textContent = '‹';
                previousButton.disabled = winnerCurrentPage === 1;
                previousButton.addEventListener('click', () => {
                    if (winnerCurrentPage > 1) {
                        winnerCurrentPage -= 1;
                        renderWinnerTable();
                    }
                });
                winnerPagination.appendChild(previousButton);

                for (let page = 1; page <= totalPages; page += 1) {
                    const pageButton = document.createElement('button');
                    pageButton.type = 'button';
                    pageButton.textContent = String(page);
                    pageButton.classList.toggle('is-active', page === winnerCurrentPage);
                    pageButton.addEventListener('click', () => {
                        winnerCurrentPage = page;
                        renderWinnerTable();
                    });
                    winnerPagination.appendChild(pageButton);
                }

                const nextButton = document.createElement('button');
                nextButton.type = 'button';
                nextButton.textContent = '›';
                nextButton.disabled = winnerCurrentPage === totalPages || totalRows === 0;
                nextButton.addEventListener('click', () => {
                    if (winnerCurrentPage < totalPages) {
                        winnerCurrentPage += 1;
                        renderWinnerTable();
                    }
                });
                winnerPagination.appendChild(nextButton);
            };

            const celebrateWinner = () => {
                if (!liveStage || !confettiLayer) {
                    return;
                }

                liveStage.classList.add('is-celebrating');
                confettiLayer.innerHTML = '';

                const palette = ['#ed3349', '#0957c3', '#ffffff', '#ef484a', '#c0dbff'];
                const pieceCount = 120;

                for (let index = 0; index < pieceCount; index += 1) {
                    const piece = document.createElement('span');
                    const left = Math.random() * 100;
                    const drift = (Math.random() - 0.5) * 220;
                    const duration = 2.4 + (Math.random() * 1.8);
                    const delay = Math.random() * 0.45;
                    const spin = ((Math.random() > 0.5 ? 1 : -1) * (360 + Math.random() * 720)).toFixed(0) + 'deg';
                    const color = palette[Math.floor(Math.random() * palette.length)];

                    piece.className = 'live-confetti' + (Math.random() > 0.72 ? ' is-streamer' : '');
                    piece.style.left = left.toFixed(2) + '%';
                    piece.style.background = color;
                    piece.style.animationDuration = duration.toFixed(2) + 's';
                    piece.style.animationDelay = delay.toFixed(2) + 's';
                    piece.style.setProperty('--confetti-drift', drift.toFixed(0) + 'px');
                    piece.style.setProperty('--confetti-spin', spin);
                    confettiLayer.appendChild(piece);

                    piece.addEventListener('animationend', () => piece.remove(), { once: true });
                }

                for (let burst = 0; burst < 3; burst += 1) {
                    const ring = document.createElement('span');
                    ring.className = 'live-celebrate-ring';
                    ring.style.animationDelay = (burst * 0.16).toFixed(2) + 's';
                    confettiLayer.appendChild(ring);
                    ring.addEventListener('animationend', () => ring.remove(), { once: true });
                }

                window.setTimeout(() => {
                    liveStage.classList.remove('is-celebrating');
                }, 2600);

                try {
                    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                    if (!AudioContextClass) {
                        return;
                    }

                    const audioContext = new AudioContextClass();
                    const now = audioContext.currentTime + 0.02;

                    const playTone = (frequency, start, duration, type, gainValue) => {
                        const oscillator = audioContext.createOscillator();
                        const gainNode = audioContext.createGain();
                        oscillator.type = type;
                        oscillator.frequency.setValueAtTime(frequency, start);
                        gainNode.gain.setValueAtTime(0.0001, start);
                        gainNode.gain.exponentialRampToValueAtTime(gainValue, start + 0.02);
                        gainNode.gain.exponentialRampToValueAtTime(0.0001, start + duration);
                        oscillator.connect(gainNode);
                        gainNode.connect(audioContext.destination);
                        oscillator.start(start);
                        oscillator.stop(start + duration + 0.04);
                    };

                    [523.25, 659.25, 783.99, 1046.5].forEach((frequency, index) => {
                        playTone(frequency, now + (index * 0.11), 0.28, 'triangle', 0.07);
                        playTone(frequency * 2, now + (index * 0.11), 0.18, 'sine', 0.035);
                    });

                    const buffer = audioContext.createBuffer(1, audioContext.sampleRate * 0.35, audioContext.sampleRate);
                    const channel = buffer.getChannelData(0);
                    for (let index = 0; index < channel.length; index += 1) {
                        channel[index] = (Math.random() * 2 - 1) * (1 - (index / channel.length));
                    }

                    const noise = audioContext.createBufferSource();
                    const noiseFilter = audioContext.createBiquadFilter();
                    const noiseGain = audioContext.createGain();
                    noise.buffer = buffer;
                    noiseFilter.type = 'highpass';
                    noiseFilter.frequency.setValueAtTime(1100, now);
                    noiseGain.gain.setValueAtTime(0.0001, now);
                    noiseGain.gain.exponentialRampToValueAtTime(0.045, now + 0.02);
                    noiseGain.gain.exponentialRampToValueAtTime(0.0001, now + 0.32);
                    noise.connect(noiseFilter);
                    noiseFilter.connect(noiseGain);
                    noiseGain.connect(audioContext.destination);
                    noise.start(now + 0.08);
                    noise.stop(now + 0.42);
                } catch (error) {
                    console.debug('Celebration audio skipped:', error);
                }
            };

            const currentHadiahLabel = () => {
                if (isBatchSelection()) {
                    return `${currentBatchCategoryLabel()} - Semua Item`;
                }

                const selectedOption = hadiahSelect.options[hadiahSelect.selectedIndex];
                if (!selectedOption || !selectedOption.value) {
                    return 'Silakan pilih hadiah';
                }

                return selectedOption.textContent;
            };

            const resetDisplayedBatchState = () => {
                winnerBox?.classList.remove('is-batch');
                winnerBox?.classList.remove('is-grandprize');
                winnerModalCard?.classList.remove('is-batch');
                winnerModalCard?.classList.remove('is-grandprize');
                batchResults?.classList.remove('is-visible');
                modalBatchResults?.classList.remove('is-visible');
            };

            const renderParticipant = (participant) => {
                resetDisplayedBatchState();
                currentDrawParticipant = participant;
                if (selectedParticipantInput) {
                    selectedParticipantInput.value = participant.id || '';
                }
                winnerName.textContent = participant.nama;
                winnerPrize.textContent = currentHadiahLabel();
                winnerMeta.textContent = participant.pn + ' | ' + participant.jabatan + ' | ' + participant.uker;
            };

            const clearPendingParticipant = () => {
                currentDrawParticipant = null;
                pendingBatchAssignments = [];
                if (selectedParticipantInput) {
                    selectedParticipantInput.value = '';
                }
                if (batchAssignmentsInput) {
                    batchAssignmentsInput.value = '';
                }
            };

            const renderPendingBatchTable = (assignments) => {
                if (!modalBatchTableBody || !modalBatchSummary) {
                    return;
                }

                modalBatchSummary.textContent = `${assignments.length} pemenang hasil undian ${currentBatchCategoryLabel()}. Scroll untuk melihat seluruh nama.`;
                modalBatchTableBody.replaceChildren();

                assignments.forEach((assignment, index) => {
                    const row = document.createElement('tr');
                    const orderCell = document.createElement('td');
                    const prizeNumberCell = document.createElement('td');
                    const participantCell = document.createElement('td');
                    const prizeCell = document.createElement('td');
                    const participantName = document.createElement('div');
                    const participantMeta = document.createElement('div');
                    const prizeName = document.createElement('div');
                    const prizeMeta = document.createElement('div');

                    orderCell.className = 'live-table-rank';
                    orderCell.textContent = `#${index + 1}`;
                    prizeNumberCell.className = 'live-table-rank';
                    prizeNumberCell.textContent = assignment.hadiah.noHadiah || '-';
                    participantName.className = 'live-table-name';
                    participantName.textContent = assignment.participant.nama || '-';
                    participantMeta.className = 'live-table-subtext';
                    participantMeta.textContent = assignment.participant.pn || 'PN tidak tersedia';
                    prizeName.className = 'live-table-name';
                    prizeName.textContent = isDoorprize(assignment.hadiah.kategori)
                        ? assignment.hadiah.prizeName : assignment.hadiah.label || '-';
                    prizeMeta.className = 'live-table-subtext';
                    prizeMeta.textContent = assignment.hadiah.kategori || 'Tanpa kategori';

                    participantCell.append(participantName, participantMeta);
                    prizeCell.append(prizeName, prizeMeta);
                    row.append(orderCell, prizeNumberCell, participantCell, prizeCell);
                    modalBatchTableBody.appendChild(row);
                });
            };

            const openPendingWinnerModal = () => {
                if (isBatchSelection()) {
                    const assignments = createBatchAssignments();

                    if (assignments.length === 0) {
                        winnerName.textContent = 'Undian Tidak Dapat Dilanjutkan';
                        winnerPrize.textContent = currentHadiahLabel();
                        winnerMeta.textContent = 'Hadiah atau peserta tersedia tidak mencukupi untuk undian batch.';
                        return false;
                    }

                    pendingBatchAssignments = assignments;
                    if (batchAssignmentsInput) {
                        batchAssignmentsInput.value = JSON.stringify(assignments.map((assignment) => ({
                            peserta_undi_id: assignment.peserta_undi_id,
                            hadiah_undi_id: assignment.hadiah_undi_id,
                        })));
                    }

                    winnerBox?.classList.add('is-batch');
                    winnerModalCard?.classList.add('is-batch');
                    modalBatchResults?.classList.add('is-visible');
                    winnerName.textContent = `Hasil Undian ${currentBatchCategoryLabel()}`;
                    winnerPrize.textContent = `${assignments.length} Pemenang Terpilih`;
                    winnerMeta.textContent = 'Daftar lengkap pemenang ditampilkan pada modal persetujuan.';
                    winnerModalName.textContent = `Hasil Undian ${currentBatchCategoryLabel()}`;
                    winnerModalPrize.textContent = `${assignments.length} Pemenang Terpilih`;
                    winnerModalMeta.textContent = 'Periksa daftar pemenang sebelum menyetujui hasil undian.';
                    renderPendingBatchTable(assignments);
                    openWinnerModal(assignments[0].hadiah.kategori);

                    return true;
                }

                if (!currentDrawParticipant) {
                    return false;
                }

                winnerModalName.textContent = currentDrawParticipant.nama;
                winnerModalPrize.textContent = currentHadiahLabel();
                winnerModalMeta.textContent = `${currentDrawParticipant.pn} | ${currentDrawParticipant.jabatan} | ${currentDrawParticipant.uker}`;
                openWinnerModal();

                return true;
            };

            const renderHadiahOptions = (keyword = '', kategori = '') => {
                const normalizedKeyword = String(keyword || '').trim().toLowerCase();
                const normalizedKategori = normalizeCategoryValue(kategori);
                const currentValue = hadiahSelect.value;
                const filteredOptions = hadiahOptions.filter((option, index) => {
                    if (index === 0) {
                        return true;
                    }

                    const matchKeyword = option.label.toLowerCase().includes(normalizedKeyword);
                    const matchKategori = normalizedKategori === '' || normalizeCategoryValue(option.kategori) === normalizedKategori;

                    return matchKeyword && matchKategori;
                });

                hadiahSelect.innerHTML = '';
                filteredOptions.forEach((option) => {
                    const optionElement = document.createElement('option');
                    optionElement.value = option.value;
                    optionElement.textContent = option.label;
                    optionElement.dataset.kategori = option.kategori;
                    optionElement.dataset.stock = String(option.stock);
                    optionElement.dataset.noHadiah = option.noHadiah;
                    hadiahSelect.appendChild(optionElement);
                });

                if ([...hadiahSelect.options].some((option) => option.value === currentValue)) {
                    hadiahSelect.value = currentValue;
                } else {
                    hadiahSelect.value = '';
                }
            };

            const setIdleState = () => {
                window.clearInterval(spinTimer);
                window.clearTimeout(grandPrizeStopTimer);
                spinTimer = null;
                grandPrizeStopTimer = null;
                isGrandPrizeStopping = false;
                winnerBox?.classList.remove('is-grandprize-drawing');
                stopButton.classList.add('is-disabled');
                syncStartButtonState();
            };

            const syncStartButtonState = () => {
                if (spinTimer || isGrandPrizeStopping) {
                    return;
                }

                const category = hadiahCategory.selectedOptions[0];
                const mode = selectedMode();
                const mass = mode === 'category';
                const selected = selectedHadiahOption();
                const slots = mass ? Number(category.dataset.stock) : mode === 'item' ? selected?.stock : 1;
                const ready = mass || hasSelectedHadiah();
                drawMode.value = mode;
                hadiahCategory.disabled = false;
                hadiahSearch.disabled = mass;
                hadiahSelect.disabled = mass;
                hadiahSelect.hidden = mass;
                modeSettings.hidden = !hadiahCategory.value || mass;
                startLabel.textContent = mass ? `Mulai Undi · ${slots} hadiah` : 'Mulai Undi';
                const scope = mass ? 'Seluruh kategori' : mode === 'item' ? 'Seluruh stok hadiah terpilih' : 'Satu hadiah per undian';
                modeHint.textContent = ready
                    ? scope + ' · ' + slots + ' hadiah untuk ' + slots + ' peserta.'
                    : hadiahCategory.value ? scope + ' · Pilih hadiah untuk melanjutkan.' : 'Pilih kategori atau hadiah untuk melihat cara undi.';
                modeHint.classList.toggle('text-danger', ready && slots > pool.length);
                if (ready && slots > pool.length) {
                    modeHint.textContent += ' Peserta belum cukup. Tersedia ' + pool.length + ' peserta.';
                }
                startButton.disabled = !ready || !slots || slots > pool.length;
            };

            startButton.addEventListener('click', () => {
                if (!pool.length) {
                    winnerName.textContent = 'Peserta Habis';
                    winnerPrize.textContent = currentHadiahLabel();
                    winnerMeta.textContent = 'Tidak ada peserta aktif yang bisa diundi';
                    return;
                }

                if (!isBatchSelection() && hadiahSelect.options.length <= 1) {
                    winnerName.textContent = 'Hadiah Habis';
                    winnerPrize.textContent = 'Tidak ada hadiah aktif';
                    winnerMeta.textContent = 'Tidak ada hadiah aktif yang bisa diundi';
                    return;
                }

                if (isBatchSelection()) {
                    const prizeSlots = getBatchPrizeSlots();
                    if (prizeSlots.length === 0 || pool.length < prizeSlots.length) {
                        winnerName.textContent = 'Undian Tidak Dapat Dilanjutkan';
                        winnerPrize.textContent = currentHadiahLabel();
                        winnerMeta.textContent = 'Hadiah atau peserta tersedia tidak mencukupi untuk undian batch.';
                        return;
                    }
                }

                resetDisplayedBatchState();
                clearPendingParticipant();
                isServerResultModal = false;
                startButton.disabled = true;
                hadiahSearch.disabled = hadiahCategory.disabled = hadiahSelect.disabled = true;
                stopButton.classList.remove('is-disabled');
                winnerBox?.classList.toggle('is-grandprize-drawing', isGrandPrizeSelection());

                renderParticipant(randomParticipant());
                spinTimer = window.setInterval(() => {
                    const participant = randomParticipant();
                    renderParticipant(participant);
                }, 90);
            });

            stopButton.addEventListener('click', (event) => {
                if (stopButton.classList.contains('is-disabled')) {
                    event.preventDefault();
                    return;
                }

                event.preventDefault();
                const presetWinner = getPresetWinnerForSelectedHadiah();

                if (isGrandPrizeSelection()) {
                    isGrandPrizeStopping = true;
                    window.clearInterval(spinTimer);
                    spinTimer = null;
                    stopButton.classList.add('is-disabled');

                    const slowDownDelays = [100, 130, 170, 220, 290, 380, 500, 660, 850];
                    let slowDownStep = 0;
                    const slowDownSpin = () => {
                        const delay = slowDownDelays[slowDownStep];
                        slowDownStep += 1;

                        if (delay) {
                            renderParticipant(randomParticipant());
                            grandPrizeStopTimer = window.setTimeout(slowDownSpin, delay);
                            return;
                        }

                        // Last step: select the preset winner if defined
                        if (presetWinner) {
                            renderParticipant(presetWinner);
                        } else {
                            renderParticipant(randomParticipant());
                        }

                        setIdleState();
                        if (openPendingWinnerModal()) {
                            celebrateWinner();
                        }
                    };

                    slowDownSpin();
                    return;
                }

                if (presetWinner) {
                    renderParticipant(presetWinner);
                }

                setIdleState();
                if (openPendingWinnerModal()) {
                    celebrateWinner();
                }
            });

            form.addEventListener('submit', (event) => {
                if (!isSavingWinner) {
                    event.preventDefault();
                    return;
                }
                setIdleState();
            });

            hadiahSearch.addEventListener('input', (event) => {
                renderHadiahOptions(event.target.value, hadiahCategory.value);
                syncStartButtonState();
            });

            hadiahCategory.addEventListener('change', (event) => {
                hadiahSearch.value = '';
                hadiahSelect.value = '';
                renderHadiahOptions('', event.target.value);
                if (!spinTimer) {
                    winnerPrize.textContent = currentHadiahLabel();
                    winnerMeta.textContent = isBatchSelection()
                        ? `Semua hadiah kategori ${currentBatchCategoryLabel()} akan diundi sekaligus`
                        : 'Pilih satu jenis hadiah untuk melanjutkan';
                }
                syncStartButtonState();
            });

            winnerSearch?.addEventListener('input', () => {
                winnerCurrentPage = 1;
                renderWinnerTable();
            });

            winnerPageSize?.addEventListener('change', () => {
                winnerCurrentPage = 1;
                renderWinnerTable();
            });

            hadiahSelect.addEventListener('change', () => {
                const key = normalizeCategoryValue(selectedHadiahOption()?.kategori);
                const category = Array.from(hadiahCategory.options).find(option => normalizeCategoryValue(option.value) === key);
                if (category && key && category.dataset.mode !== 'single') {
                    hadiahCategory.value = category.value;
                    hadiahSearch.value = '';
                    if (selectedMode() === 'category') hadiahSelect.value = '';
                    renderHadiahOptions('', category.value);
                }
                if (!spinTimer) {
                    winnerPrize.textContent = currentHadiahLabel();
                    winnerMeta.textContent = hasSelectedHadiah() || isBatchSelection()
                        ? 'Peserta siap diundi'
                        : 'Silakan pilih hadiah terlebih dahulu';
                }

                syncStartButtonState();
            });

            renderHadiahOptions(hadiahSearch.value, hadiahCategory.value);
            if (isInitialBatchWinner) {
                winnerBox?.classList.add('is-batch');
                winnerModalCard?.classList.add('is-batch');
                batchResults?.classList.add('is-visible');
                modalBatchResults?.classList.add('is-visible');
            }
            syncStartButtonState();
            renderWinnerTable();
            updateClock();
            window.setInterval(updateClock, 1000);

            if (liveStage?.dataset.shouldCelebrate === '1') {
                window.setTimeout(() => {
                    celebrateWinner();
                    openWinnerModal(@json($isBatchWinner ? ($winnerBatchItems->first()['kategori'] ?? $batchWinnerKategori) : ''));
                }, 180);
            }

            winnerModalApprove?.addEventListener('click', () => {
                if (isServerResultModal) {
                    closeWinnerModal();
                    return;
                }

                if ((!currentDrawParticipant && pendingBatchAssignments.length === 0) || isSavingWinner) {
                    return;
                }

                isSavingWinner = true;
                winnerModalApprove.disabled = true;
                winnerModalReject.disabled = true;
                winnerModalApprove.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan...';

                if (form && typeof form.reportValidity === 'function' && !form.reportValidity()) {
                    isSavingWinner = false;
                    winnerModalApprove.disabled = false;
                    winnerModalReject.disabled = false;
                    winnerModalApprove.innerHTML = '<i class="fa-solid fa-check"></i> Setujui / Sah';
                    return;
                }

                closeWinnerModal();
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    HTMLFormElement.prototype.submit.call(form);
                }
            });

            winnerModalReject?.addEventListener('click', () => {
                if (!currentWinnerIds || currentWinnerIds.length === 0) {
                    closeWinnerModal();
                    clearPendingParticipant();
                    resetWinnerDisplay();
                    syncStartButtonState();
                    return;
                }

                confirmWinnerRemoval(currentWinnerIds, currentWinnerIds.length > 1
                    ? 'Semua ' + currentWinnerIds.length + ' kemenangan dalam hasil ini akan dibatalkan.'
                    : 'Kemenangan ini akan dibatalkan.');
            });
        })();
    </script>
@endpush
