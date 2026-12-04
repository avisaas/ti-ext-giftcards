<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('gift_card_templates')) {
            Schema::create('gift_card_templates', function (Blueprint $table): void {
                $table->increments('template_id');
                $table->string('code', 64)->unique();
                $table->string('name', 160);
                $table->string('category', 64)->default('classic')->index();
                $table->text('description')->nullable();
                $table->string('default_headline', 160)->nullable();
                $table->text('default_message')->nullable();
                $table->string('badge_text', 64)->nullable();
                $table->string('design_type', 32)->default('preset');
                $table->string('background_type', 32)->default('gradient');
                $table->string('bg_primary', 64)->default('#1E293B');
                $table->string('bg_secondary', 64)->default('#0F172A');
                $table->string('accent_color', 64)->default('#F59E0B');
                $table->string('text_color', 64)->default('#FFFFFF');
                $table->string('pattern', 48)->nullable()->default('gold_foil');
                $table->string('font_style', 32)->default('serif');
                $table->text('artwork_svg')->nullable();
                $table->string('cover_image', 255)->nullable();
                $table->json('preset_amounts')->nullable();
                $table->json('translations')->nullable();
                $table->boolean('allow_custom_design')->default(false);
                $table->boolean('is_featured')->default(false);
                $table->integer('priority')->default(0);
                $table->boolean('status')->default(true)->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('gift_cards')) {
            Schema::create('gift_cards', function (Blueprint $table): void {
                $table->bigIncrements('gift_card_id');
                $table->string('code', 40)->unique();
                $table->string('code_normalized', 40)->unique();
                $table->string('view_token', 64)->unique();
                $table->string('claim_token', 64)->nullable()->unique();
                $table->string('pin_hash', 255)->nullable();
                $table->unsignedInteger('template_id')->nullable()->index();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->unsignedBigInteger('order_menu_id')->nullable()->index();
                $table->unsignedBigInteger('location_id')->nullable()->index();
                $table->unsignedBigInteger('purchaser_customer_id')->nullable()->index();
                $table->unsignedBigInteger('claimed_by_customer_id')->nullable()->index();
                $table->string('currency_code', 12)->default('USD');
                $table->decimal('initial_balance', 15, 4);
                $table->decimal('balance', 15, 4);
                $table->string('status', 32)->default('active')->index();
                $table->string('delivery_mode', 24)->default('email');
                $table->string('locale', 16)->default('en');
                $table->string('recipient_name', 120)->nullable();
                $table->string('recipient_email', 160)->nullable()->index();
                $table->string('sender_name', 120)->nullable();
                $table->string('sender_email', 160)->nullable();
                $table->text('personal_message')->nullable();
                $table->json('custom_design')->nullable();
                $table->timestamp('scheduled_send_at')->nullable()->index();
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('claimed_at')->nullable();
                $table->timestamp('expires_at')->nullable()->index();
                $table->timestamp('last_used_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('gift_card_wallets')) {
            Schema::create('gift_card_wallets', function (Blueprint $table): void {
                $table->bigIncrements('wallet_id');
                $table->unsignedBigInteger('customer_id')->unique();
                $table->string('currency_code', 12)->default('USD');
                $table->decimal('balance', 15, 4)->default(0);
                $table->decimal('lifetime_credited', 15, 4)->default(0);
                $table->decimal('lifetime_debited', 15, 4)->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('gift_card_transactions')) {
            Schema::create('gift_card_transactions', function (Blueprint $table): void {
                $table->bigIncrements('transaction_id');
                $table->unsignedBigInteger('gift_card_id')->nullable()->index();
                $table->unsignedBigInteger('wallet_id')->nullable()->index();
                $table->unsignedBigInteger('customer_id')->nullable()->index();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->unsignedBigInteger('admin_user_id')->nullable();
                $table->string('type', 32)->index();
                $table->decimal('amount', 15, 4);
                $table->decimal('balance_after', 15, 4)->default(0);
                $table->string('reference', 120)->nullable();
                $table->string('note', 255)->nullable();
                $table->json('meta')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('gift_card_redemptions')) {
            Schema::create('gift_card_redemptions', function (Blueprint $table): void {
                $table->bigIncrements('redemption_id');
                $table->unsignedBigInteger('order_id')->index();
                $table->unsignedBigInteger('gift_card_id')->nullable()->index();
                $table->unsignedBigInteger('wallet_id')->nullable()->index();
                $table->unsignedBigInteger('customer_id')->nullable()->index();
                $table->string('source_type', 16)->default('card');
                $table->decimal('amount', 15, 4);
                $table->string('status', 24)->default('reserved')->index();
                $table->timestamp('reserved_until')->nullable()->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('gift_card_cart_drafts')) {
            Schema::create('gift_card_cart_drafts', function (Blueprint $table): void {
                $table->bigIncrements('draft_id');
                $table->string('token', 32)->unique();
                $table->string('cart_instance', 64)->default('default')->index();
                $table->string('cart_row_id', 64)->nullable()->index();
                $table->string('session_id', 128)->nullable()->index();
                $table->unsignedBigInteger('customer_id')->nullable()->index();
                $table->unsignedInteger('template_id')->nullable();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->unsignedBigInteger('order_menu_id')->nullable()->index();
                $table->decimal('unit_amount', 15, 4);
                $table->unsignedInteger('quantity')->default(1);
                $table->string('delivery_mode', 24)->default('email');
                $table->string('locale', 16)->default('en');
                $table->string('recipient_name', 120)->nullable();
                $table->string('recipient_email', 160)->nullable();
                $table->string('sender_name', 120)->nullable();
                $table->text('personal_message')->nullable();
                $table->timestamp('scheduled_send_at')->nullable();
                $table->string('custom_image_path', 255)->nullable();
                $table->json('design_payload')->nullable();
                $table->string('status', 24)->default('in_cart')->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_card_cart_drafts');
        Schema::dropIfExists('gift_card_redemptions');
        Schema::dropIfExists('gift_card_transactions');
        Schema::dropIfExists('gift_card_wallets');
        Schema::dropIfExists('gift_cards');
        Schema::dropIfExists('gift_card_templates');
    }
};
