<style>
    /* @page {
        margin: 0.5in;
    } */

    @page {
        margin-top: 0.1in;
        margin-right: 0.5in;
        margin-bottom: 0.45in;
        margin-left: 0.5in;
    }

    body {
        font-family: Arial, Helvetica, sans-serif;
        font-size: 11px;
        color: #000;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    .header-company {
        font-size: 20px;
        font-weight: bold;
        color: #005b96;
        margin: 0;
        line-height: 1.1;
    }

    .header-sub {
        font-size: 9px;
        margin: 0;
    }

    .info-bar {
        margin-top: 15px;
        /* border-top: 1px solid #000;
        border-bottom: 1px solid #000; */
        padding: 4px 0;
        text-align: right;
        font-weight: bold;
        font-size: 11px;
    }

    .title-bar {
        background-color: #f8cbad;
        text-align: center;
        font-weight: bold;
        font-size: 14px;
        padding: 4px 0;
        margin-bottom: 10px;
        /* border-bottom: 1px solid #000; */
    }

    .sub-title {
        font-size: 12px;
        color: #555;
        text-align: center;
    }

    .control-section {
        /* border-bottom: 1px solid #000; */
    }

    .control-section td {
        padding: 4px 0;
        font-weight: bold;
    }

    .control-val {
        border-bottom: 1px solid #000;
        text-align: center;
        display: inline-block;
        min-width: 150px;
    }

    .instructions {
        border-bottom: 1px solid #000;
        padding: 5px;
    }

    .instructions ol {
        margin: 0;
        padding-left: 15px;
    }

    .instructions li {
        margin-bottom: 2px;
    }

    .data-table th {
        background-color: #f2f2f2;
        border-bottom: 1px solid #000;
        border-right: 1px solid #000;
        text-align: center;
        padding: 5px;
        text-transform: uppercase;
    }

    .data-table td {
        border-bottom: 1px solid #000;
        border-right: 1px solid #000;
        padding: 6px 5px;
        text-align: center;
    }

    .data-table th:last-child,
    .data-table td:last-child {
        border-right: none;
    }

    .name-col {
        text-align: left !important;
        font-weight: bold;
        text-transform: uppercase;
        width: 35%;
    }

    .remarks {
        border-bottom: 1px solid #000;
        padding: 5px;
    }

    .nothing-follows {
        border-bottom: 1px solid #000;
        text-align: center;
        font-weight: bold;
        letter-spacing: 3px;
        padding: 4px 0;
        text-transform: uppercase;
    }

    .signature-section {
        margin-top: 15px;
    }

    .signature-section td {
        vertical-align: top;
        padding: 5px;
    }

    .sig-row {
        height: 60px;
    }

    .sig-line {
        border-bottom: 1px solid #000;
        width: 80%;
        height: 30px;
    }

    .sig-name {
        font-weight: bold;
        text-transform: uppercase;
        text-align: center;
        width: 80%;
        margin-top: 2px;
    }

    .sig-title {
        text-align: center;
        font-size: 10px;
        width: 80%;
    }

    .form-fields td {
        padding: 6px 4px;
        border-bottom: 1px solid #ccc;
    }

    .form-fields td.label {
        width: 28%;
        font-weight: bold;
    }

    .header {
        text-align: center;
        margin-bottom: 20px;
    }

    .title {
        font-size: 18px;
        font-weight: bold;
        margin-top: 5px;
    }

    .sub-title {
        font-size: 12px;
        color: #555;
    }

    .section {
        margin-top: 20px;
    }

    .section-title {
        font-weight: bold;
        margin-bottom: 8px;
        border-bottom: 1px solid #000;
        padding-bottom: 3px;
    }

    .no-border-table {
        border: none;
    }

    .no-border-table th,
    .no-border-table td {
        border: none !important;
        padding: 4px 6px;
    }

    .no-border-table {
        margin-top: 0;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
    }

    table th,
    table td {
        border: 1px solid #ccc;
        padding: 6px;
        text-align: left;
    }

    table th {
        background-color: #f2f2f2;
    }

    .text-right {
        text-align: right;
    }

    .footer {
        width: 100%;
        margin-top: 20px;
        text-align: center;
    }

    .signature {
        position: relative;
        width: 45%;
        display: inline-block;
        vertical-align: top;
        text-align: center;
    }

    .signature-label {
        margin-bottom: 5px;
        text-align: left;
    }

    .signature-area {
        position: relative;
        width: 260px;
        height: 75px;
        margin: 0 auto;
    }

    .signature-line {
        position: absolute;
        width: 260px;
        left: 0;
        bottom: 25px;
        border-bottom: 1px solid #000;
        z-index: 1;
    }

    .signature-image {
        position: absolute;
        width: 80px;
        height: auto;
        left: 50%;
        bottom: 10px;
        transform: translateX(-50%);
        z-index: 3;
    }

    .signature-name {
        position: absolute;
        width: 100%;
        left: 0;
        bottom: 0;
        text-align: center;
        z-index: 2;
    }

    .signature-position {
        margin-top: 2px;
    }

    .status-returned {
        color: green;
        font-weight: bold;
    }

    .status-damaged {
        color: orange;
        font-weight: bold;
    }

    .status-lost {
        color: red;
        font-weight: bold;
    }

    .status-pending {
        color: gray;
        font-weight: bold;
    }
</style>
