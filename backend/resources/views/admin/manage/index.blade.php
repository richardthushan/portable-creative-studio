@extends('layouts.admin')
@section('title', $title.' | PCS Admin')
@section('page-heading', $title)
@section('content')
<div class="admin-page-intro"><p>Review and manage current PCS records.</p></div>
@if(session('status'))<div class="admin-flash" role="status">{{ session('status') }}</div>@endif
<form class="admin-filter-form" method="get"><label>Search <input type="search" name="q" value="{{ request('q') }}" placeholder="Name, email or record"></label>
@if(isset($statuses))<label>Status <select name="status"><option value="">All statuses</option>@foreach($statuses as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ str($status)->replace('_',' ')->title() }}</option>@endforeach</select></label>@endif
<button class="admin-action-button" type="submit">Filter</button><a class="admin-secondary-button" href="{{ url()->current() }}">Clear</a></form>
<section class="admin-panel"><div class="admin-table-wrap"><table class="admin-table"><thead><tr>
@if($type === 'customers')<th>Customer</th><th>Bookings</th><th>Orders</th><th>AI projects</th><th>Support</th><th>Joined</th>
@elseif($type === 'bookings')<th>Customer</th><th>Service</th><th>Preferred date</th><th>Request</th><th>Status</th><th>Order</th><th>Actions</th>
@elseif($type === 'orders')<th>Order</th><th>Customer</th><th>Service</th><th>Progress</th><th>Status</th><th>Details</th>
@elseif($type === 'projects')<th>Customer</th><th>Studio</th><th>Instructions</th><th>Files</th><th>Status</th><th>Details</th>
@elseif($type === 'support')<th>Customer</th><th>Subject</th><th>Category</th><th>Replies</th><th>Status</th><th>Details</th>
@elseif($type === 'files')<th>Customer</th><th>File</th><th>Type</th><th>Size</th><th>Uploaded</th><th>Action</th>
@elseif($type === 'portfolio')<th>Title</th><th>Category</th><th>Slug</th><th>Published</th><th>Featured</th><th>Order</th>
@else<th>Notification</th><th>Message</th><th>Created</th><th>Read</th>@endif
</tr></thead><tbody>
@forelse($records as $item)<tr>
@if($type === 'customers')<td><a href="{{ route('admin.customers.show', $item) }}"><strong>{{ $item->name }}</strong></a><small>{{ $item->email }}</small></td><td>{{ $item->customer_bookings_count }}</td><td>{{ $item->customer_orders_count }}</td><td>{{ $item->ai_projects_count }}</td><td>{{ $item->support_tickets_count }}</td><td>{{ $item->created_at->format('M j, Y') }}</td>
@elseif($type === 'bookings')<td>{{ $item->customer?->name }}<small>{{ $item->customer?->email }}</small></td><td>{{ $item->service_name }}</td><td>{{ $item->preferred_date?->format('M j, Y') }}</td><td><details><summary>View request</summary>{{ $item->details }}</details></td><td><span class="admin-status">{{ str($item->status)->replace('_',' ')->title() }}</span></td><td>{{ $item->order?->reference ?? '—' }}</td><td><form method="post" action="{{ route('admin.bookings.update', $item) }}">@csrf @method('PATCH')<select name="status" aria-label="Booking status">@foreach($statuses as $status)<option value="{{ $status }}" @selected($item->status === $status)>{{ str($status)->title() }}</option>@endforeach</select><button class="admin-action-button">Update</button></form>@if(!$item->order && !in_array($item->status, ['cancelled','rejected']))<form method="post" action="{{ route('admin.bookings.confirm', $item) }}" onsubmit="return confirm('Confirm this booking and create its order?')">@csrf<button class="admin-action-button">Confirm & create order</button></form>@endif</td>
@elseif($type === 'orders')<td><a href="{{ route('admin.orders.show', $item) }}">{{ $item->reference }}</a></td><td>{{ $item->customer?->name }}<small>{{ $item->customer?->email }}</small></td><td>{{ $item->booking?->service_name ?? 'Studio service' }}</td><td>{{ $item->progress }}%</td><td>{{ $item->statusLabel() }}</td><td><a href="{{ route('admin.orders.show', $item) }}">Manage</a></td>
@elseif($type === 'projects')<td>{{ $item->customer?->name }}<small>{{ $item->customer?->email }}</small></td><td>{{ ucfirst($item->studio_type ?? 'legacy') }}</td><td>{{ str($item->instructions)->limit(90) }}</td><td>{{ $item->files->count() }}</td><td>{{ $item->statusLabel() }}</td><td><a href="{{ route('admin.projects.show', $item) }}">Review</a></td>
@elseif($type === 'support')<td>{{ $item->customer?->name }}<small>{{ $item->customer?->email }}</small></td><td>{{ $item->subject }}</td><td>{{ $item->categoryLabel() }}</td><td>{{ $item->replies_count }}</td><td>{{ str($item->status)->replace('_',' ')->title() }}</td><td><a href="{{ route('admin.support.show', $item) }}">Open</a></td>
@elseif($type === 'files')<td>{{ $item->customer?->name }}<small>{{ $item->customer?->email }}</small></td><td>{{ $item->original_name }}</td><td>{{ $item->mime_type }}</td><td>{{ number_format($item->size / 1024, 1) }} KB</td><td>{{ $item->created_at->format('M j, Y') }}</td><td><a href="{{ route('admin.files.download', $item) }}">Authorized download</a></td>
@elseif($type === 'portfolio')<td>{{ $item->title }}</td><td>{{ $item->category?->name ?? '—' }}</td><td>{{ $item->slug }}</td><td>{{ $item->is_published ? 'Published' : 'Draft' }}</td><td>{{ $item->is_featured ? 'Yes' : 'No' }}</td><td>{{ $item->display_order }}</td>
@else<td>{{ $item->data['title'] ?? 'PCS update' }}</td><td>{{ $item->data['message'] ?? 'Account update' }}</td><td>{{ $item->created_at?->format('M j, Y g:i a') }}</td><td>{{ $item->read_at ? 'Read' : 'Unread' }}</td>@endif
</tr>@empty<tr><td colspan="6"><div class="admin-empty"><strong>No records found</strong><p>Try changing your search or filters.</p></div></td></tr>@endforelse
</tbody></table></div>{{ $records->links() }}</section>
@endsection
