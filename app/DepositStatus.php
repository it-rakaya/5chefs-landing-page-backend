<?php

namespace App;

enum DepositStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
}
