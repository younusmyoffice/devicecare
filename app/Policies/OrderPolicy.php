<?php

namespace App\Policies;

use App\Models\Order;

/** Ownership rules for {@see Order}; see OwnedRecordPolicy. */
class OrderPolicy extends OwnedRecordPolicy {}
