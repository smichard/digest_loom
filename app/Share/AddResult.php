<?php

namespace App\Share;

enum AddResult
{
    case Added;
    case AlreadyShared;
    case NotStarred;
}
