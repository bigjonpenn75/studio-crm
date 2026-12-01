<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Artists, their availability, clients and bookings.
     * Money is stored in pence. Dates and times are studio-local (Europe/London).
     */
    public function up(): void
    {
        // Studio-wide booking rules (see App\Models\Setting::DEFAULTS).
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('artists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete(); // their login, if any
            $table->string('name', 150);
            $table->string('slug', 150)->unique(); // used in booking form URLs and embeds
            $table->text('bio')->nullable();
            $table->json('styles')->nullable();
            $table->string('photo_path')->nullable();
            // Null = use the studio default from settings.
            $table->unsignedSmallInteger('consultation_minutes')->nullable();
            $table->unsignedInteger('deposit_pence')->nullable();
            $table->unsignedSmallInteger('buffer_minutes')->nullable();
            $table->boolean('bookable')->default(true); // shown on the public booking form
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes(); // keeps history and past bookings intact
        });

        // Weekly pattern. Several rows per weekday allow split days.
        Schema::create('working_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artist_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday'); // ISO: 1 = Monday … 7 = Sunday
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();
            $table->index(['artist_id', 'weekday']);
        });

        // One-off days. Any rows for a date replace the weekly pattern for that date;
        // a row with no times means "not working that day".
        Schema::create('availability_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artist_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index(['artist_id', 'date']);
        });

        // Studio-wide closed days (bank holidays, conventions, refits).
        Schema::create('closures', function (Blueprint $table) {
            $table->id();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('reason')->nullable();
            $table->timestamps();
            $table->index(['starts_on', 'ends_on']);
        });

        // Holiday requests and sickness. Only approved absences remove availability.
        Schema::create('absences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artist_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('status', 20)->default('requested')->index();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('note')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->index(['artist_id', 'starts_on', 'ends_on']);
        });

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable();
            $table->string('email')->nullable()->index();
            $table->string('phone', 30)->nullable()->index();
            $table->date('date_of_birth')->nullable(); // age check for tattooing
            $table->text('notes')->nullable();
            // Marketing consent, per channel.
            $table->boolean('marketing_email')->default(false);
            $table->boolean('marketing_sms')->default(false);
            $table->boolean('marketing_whatsapp')->default(false);
            $table->timestamp('marketing_consent_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 12)->unique(); // shown to the client
            $table->foreignId('artist_id')->constrained();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete(); // null while only held
            $table->string('type', 20)->default('consultation');
            $table->string('status', 20)->default('held')->index();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->dateTime('hold_expires_at')->nullable();
            $table->unsignedInteger('deposit_pence')->default(0); // deposit required for this booking
            // The tattoo brief from the booking form.
            $table->string('piece_type', 30)->nullable(); // new | cover_up | continuation
            $table->string('style', 100)->nullable();
            $table->string('placement', 100)->nullable();
            $table->string('size', 100)->nullable();
            $table->text('description')->nullable();
            $table->string('source', 100)->nullable(); // campaign / tracking parameter
            $table->text('notes')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['artist_id', 'starts_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        foreach (['bookings', 'clients', 'absences', 'closures', 'availability_overrides', 'working_hours', 'artists', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
