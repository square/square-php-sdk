<?php

namespace Square\Types;

enum DeviceAttributesDeviceType: string
{
    case Terminal = "TERMINAL";
    case Register = "REGISTER";
    case Ios = "IOS";
    case Android = "ANDROID";
    case Handheld = "HANDHELD";
    case Kiosk = "KIOSK";
    case SoloStation = "SOLO_STATION";
}
