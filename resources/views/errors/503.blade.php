{{-- Laravel's own maintenance (php artisan down, used by scripts/deploy.sh) shows the same designed page. --}}
@include('maintenance', ['message' => \App\Support\Maintenance::on() ? \App\Support\Maintenance::message() : \App\Support\Maintenance::DEFAULT_MESSAGE, 'until' => \App\Support\Maintenance::on() ? \App\Support\Maintenance::until() : null])
