<?php

return [
    'common' => ['account' => 'Account'],
    'dashboard' => [
        'tracking_title' => 'Tracking status',
        'tracking_text' => 'The worker location appears on the order only after a real assignment and a recent device signal.',
        'promise_title' => 'Your BiKuBe account',
    ],
    'orders' => [
        'quote_ready' => 'Quote ready: :amount :currency · payment has not been reserved',
        'quote_accepted' => 'Quote accepted · payment reservation has not started',
        'quote_declined' => 'Quote declined · no funds were reserved',
    ],
    'support' => [
        'eyebrow' => 'Customer help', 'title' => 'Support', 'subtitle' => 'Help with orders, payments and account access', 'new' => 'New request', 'summary' => 'Support overview',
        'active' => 'Active', 'finished' => 'Finished', 'safe_next' => 'If this concerns an order, open the order and contact support from its details.', 'open_orders' => 'Open orders', 'updated' => 'Updated',
        'empty_title' => 'No support requests yet', 'empty_text' => 'Create a request when you need help with an order, payment or account access.', 'first' => 'Create request',
        'create_title' => 'Create request',
        'create_subtitle' => 'Describe your issue and optionally link one of your orders.',
        'order_label' => 'Related order',
        'order_none' => 'No order',
        'subject' => 'Subject',
        'subject_placeholder' => 'Briefly describe the issue',
        'category' => 'Category',
        'message' => 'Message',
        'message_placeholder' => 'What happened and what outcome do you need?',
        'submit' => 'Send request',
        'cancel' => 'Cancel',
        'thread' => 'Conversation',
        'reply' => 'Reply',
        'reply_placeholder' => 'Add more details…',
        'send' => 'Send reply',
        'details' => 'Request details',
        'description' => 'Description',
        'categories' => ['customer_question' => 'General question', 'delivery_issue' => 'Service or delivery', 'payment_issue' => 'Payment or reservation', 'account_access' => 'Account access', 'other' => 'Other'],
        'priority' => ['high' => 'High', 'medium' => 'Medium', 'low' => 'Low', 'normal' => 'Normal'],
        'status' => ['open' => 'Open', 'pending_customer' => 'Waiting for customer', 'pending_worker' => 'Waiting for worker', 'pending_internal' => 'Internal review', 'escalated' => 'Escalated', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'closed' => 'Closed', 'draft' => 'Draft', 'submitted' => 'Submitted', 'quote_prepared' => 'Quote prepared', 'accepted' => 'Accepted', 'assigned' => 'Worker assigned', 'en_route' => 'Worker en route', 'arrived' => 'Worker arrived', 'shopping' => 'Shopping', 'picked_up' => 'Picked up', 'delivering' => 'Delivering', 'completed' => 'Completed', 'cancelled' => 'Cancelled']
    ],
];
