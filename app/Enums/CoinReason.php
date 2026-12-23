<?php

namespace App\Enums;

/** Why coins were credited or debited. Stored as text in `coin_transactions.reason`. */
enum CoinReason: string
{
    case BreedingReward = 'breeding_reward';
    case AchievementReward = 'achievement_reward';
    case BoxPurchase = 'box_purchase';
}
