<?php

namespace Square\Types;

enum ApplicationType: string
{
    case SquarePos = "SQUARE_POS";
    case Retail = "RETAIL";
    case Restaurant = "RESTAURANT";
    case Invoices = "INVOICES";
    case Appointments = "APPOINTMENTS";
    case Kds = "KDS";
    case TerminalApi = "TERMINAL_API";
    case ReaderSdk = "READER_SDK";
    case FnbKiosk = "FNB_KIOSK";
    case Kiosk = "KIOSK";
    case SquidKiosk = "SQUID_KIOSK";
}
