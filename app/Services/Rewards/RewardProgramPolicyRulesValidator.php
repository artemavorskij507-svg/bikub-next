<?php

declare(strict_types=1);
namespace App\Services\Rewards;
final class RewardProgramPolicyRulesValidator
{
 private const ROOT=['program_enabled','earning_enabled','redemption_enabled','referrals_enabled','points_per_nok','points_per_completed_order','minimum_order_ore','pending_days','expiry_days','points_per_nok_redemption','maximum_redemption_percent','earning_reversal_mode','max_reward_debt_points','referrals'];
 private const REF=['referrer_points','referred_customer_points','qualification_order_count','reward_delay_days'];
 public function validateForActivation(array $r): void {
  foreach(self::ROOT as $k) if(!array_key_exists($k,$r)) throw new RewardPolicyLifecycleException("POLICY_RULE_REQUIRED:$k");
  foreach($r as $k=>$_) if(!in_array($k,self::ROOT,true)) throw new RewardPolicyLifecycleException("POLICY_RULE_UNSUPPORTED:$k");
  foreach(['program_enabled','earning_enabled','redemption_enabled','referrals_enabled'] as $k) if(!is_bool($r[$k])) throw new RewardPolicyLifecycleException("POLICY_RULE_BOOLEAN:$k");
  foreach(['points_per_nok'=>0,'points_per_completed_order'=>0,'minimum_order_ore'=>0,'pending_days'=>0,'expiry_days'=>1,'points_per_nok_redemption'=>1,'maximum_redemption_percent'=>0,'max_reward_debt_points'=>0] as $k=>$min) $this->int($r[$k],$k,$min,$k==='maximum_redemption_percent'?100:null);
  if(!is_string($r['earning_reversal_mode'])||!in_array($r['earning_reversal_mode'],['block','debt'],true)) throw new RewardPolicyLifecycleException('POLICY_RULE_INVALID:earning_reversal_mode');
  if($r['expiry_days']<=$r['pending_days']) throw new RewardPolicyLifecycleException('POLICY_RULE_EXPIRY_MUST_EXCEED_PENDING');
  if($r['earning_enabled']&&$r['points_per_nok']===0&&$r['points_per_completed_order']===0) throw new RewardPolicyLifecycleException('POLICY_RULE_ENABLED_EARNING_RATE_REQUIRED');
  if($r['redemption_enabled']&&($r['points_per_nok_redemption']===0||$r['maximum_redemption_percent']===0)) throw new RewardPolicyLifecycleException('POLICY_RULE_ENABLED_REDEMPTION_RATE_REQUIRED');
  if(!is_array($r['referrals'])) throw new RewardPolicyLifecycleException('POLICY_RULE_INVALID:referrals');
  foreach(self::REF as $k) if(!array_key_exists($k,$r['referrals'])) throw new RewardPolicyLifecycleException("POLICY_RULE_REQUIRED:referrals.$k");
  foreach($r['referrals'] as $k=>$_) if(!in_array($k,self::REF,true)) throw new RewardPolicyLifecycleException("POLICY_RULE_UNSUPPORTED:referrals.$k");
  $this->int($r['referrals']['referrer_points'],'referrals.referrer_points',0);$this->int($r['referrals']['referred_customer_points'],'referrals.referred_customer_points',0);$this->int($r['referrals']['qualification_order_count'],'referrals.qualification_order_count',1);$this->int($r['referrals']['reward_delay_days'],'referrals.reward_delay_days',0);
  if($r['referrals_enabled']&&$r['referrals']['referrer_points']===0&&$r['referrals']['referred_customer_points']===0) throw new RewardPolicyLifecycleException('POLICY_RULE_ENABLED_REFERRAL_REWARD_REQUIRED');
  if($r['program_enabled']&&!$r['earning_enabled']&&!$r['redemption_enabled']&&!$r['referrals_enabled']) throw new RewardPolicyLifecycleException('POLICY_RULE_ENABLED_PROGRAM_MODULE_REQUIRED');
 }
 private function int(mixed $v,string $k,int $min,?int $max=null):void {if(!is_int($v)||$v<$min||($max!==null&&$v>$max)) throw new RewardPolicyLifecycleException("POLICY_RULE_INVALID:$k");}
}
