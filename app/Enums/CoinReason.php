<?php

namespace App\Enums;

/** Why coins were credited or debited. Stored as text in `coin_transactions.reason`. */
enum CoinReason: string
{
    case BreedingReward = 'breeding_reward';
    case AchievementReward = 'achievement_reward';
    case BoxPurchase = 'box_purchase';
    /** The breeder pays the offer fee when a community breeding starts. */
    case CommunityFeePaid = 'community_fee_paid';
    /** The owner of the community Blob receives the fee. */
    case CommunityFeeReceived = 'community_fee_received';
}
