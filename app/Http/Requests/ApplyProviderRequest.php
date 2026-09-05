<?php

namespace App\Http\Requests;

/**
 * The provider application shares the exact marketplace-profile validation
 * (including the phone uniqueness rule). Approval later turns this data into a
 * real provider profile, so the contract must match onboarding one-to-one.
 */
class ApplyProviderRequest extends StoreProviderProfileRequest {}
