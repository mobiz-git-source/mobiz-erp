@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern - MobizErpController@notifRule_create (the old page had 4 unclosed divs) --}}
@include('partials.mz-master-form', [
  'title' => 'New notification rule', 'sub' => 'Who is told when a document reaches a stage',
  'action' => route('notification-rule.store'), 'backUrl' => route('notification-rule.index'),
  'fields' => [
    ['name' => 'module', 'label' => 'Module', 'required' => true, 'maxlength' => 100, 'placeholder' => 'e.g. purchase'],
    ['name' => 'stage', 'label' => 'Stage', 'required' => true, 'maxlength' => 100, 'placeholder' => 'e.g. confirmed'],
    ['name' => 'notify_type', 'label' => 'Notify', 'type' => 'select', 'options' => ['Role' => 'Role', 'Department' => 'Department', 'User' => 'User']],
    ['name' => 'notify_ref', 'label' => 'Notify ref (id)', 'type' => 'number', 'hint' => 'Id of the role, department or user'],
    ['name' => 'channel', 'label' => 'Channel', 'type' => 'select', 'options' => ['System' => 'System', 'Email' => 'Email']],
    ['name' => 'message_template', 'label' => 'Message template', 'type' => 'textarea', 'rows' => 2],
    ['name' => 'escalation_enabled', 'label' => 'Escalate if not acted on', 'type' => 'checkbox', 'sendZero' => true],
    ['name' => 'escalation_after_hours', 'label' => 'Escalate after (hours)', 'type' => 'number'],
    ['name' => 'reminder_enabled', 'label' => 'Send reminders', 'type' => 'checkbox', 'sendZero' => true],
    ['name' => 'reminder_interval_hours', 'label' => 'Reminder every (hours)', 'type' => 'number'],
  ],
])
@endsection
