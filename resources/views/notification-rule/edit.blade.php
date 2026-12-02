@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@notifRule_edit --}}
@include('partials.mz-master-form', [
  'title' => 'Edit notification rule', 'sub' => $rule->module . ' · ' . $rule->stage,
  'action' => route('notification-rule.update', $rule->id), 'method' => 'PUT', 'backUrl' => route('notification-rule.index'),
  'fields' => [
    ['name' => 'module', 'label' => 'Module', 'required' => true, 'maxlength' => 100, 'placeholder' => 'e.g. purchase', 'value' => $rule->module],
    ['name' => 'stage', 'label' => 'Stage', 'required' => true, 'maxlength' => 100, 'placeholder' => 'e.g. confirmed', 'value' => $rule->stage],
    ['name' => 'notify_type', 'label' => 'Notify', 'type' => 'select', 'options' => ['Role' => 'Role', 'Department' => 'Department', 'User' => 'User'], 'value' => $rule->notify_type],
    ['name' => 'notify_ref', 'label' => 'Notify ref (id)', 'type' => 'number', 'hint' => 'Id of the role, department or user', 'value' => $rule->notify_ref],
    ['name' => 'channel', 'label' => 'Channel', 'type' => 'select', 'options' => ['System' => 'System', 'Email' => 'Email'], 'value' => $rule->channel],
    ['name' => 'message_template', 'label' => 'Message template', 'type' => 'textarea', 'rows' => 2, 'value' => $rule->message_template],
    ['name' => 'escalation_enabled', 'label' => 'Escalate if not acted on', 'type' => 'checkbox', 'sendZero' => true, 'value' => $rule->escalation_enabled],
    ['name' => 'escalation_after_hours', 'label' => 'Escalate after (hours)', 'type' => 'number', 'value' => $rule->escalation_after_hours],
    ['name' => 'escalate_to_type', 'label' => 'Escalate to', 'type' => 'select', 'options' => ['Role' => 'Role', 'User' => 'User', 'Department' => 'Department'], 'placeholder' => 'Select', 'value' => $rule->escalate_to_type],
    ['name' => 'escalate_to_ref', 'label' => 'Escalate to ref (id)', 'type' => 'number', 'value' => $rule->escalate_to_ref],
    ['name' => 'reminder_enabled', 'label' => 'Send reminders', 'type' => 'checkbox', 'sendZero' => true, 'value' => $rule->reminder_enabled],
    ['name' => 'reminder_interval_hours', 'label' => 'Reminder every (hours)', 'type' => 'number', 'value' => $rule->reminder_interval_hours],
    ['name' => 'is_active', 'label' => 'Status', 'type' => 'select', 'options' => [1 => 'Active', 0 => 'Inactive'], 'value' => $rule->is_active ? 1 : 0],
  ],
])
@endsection
