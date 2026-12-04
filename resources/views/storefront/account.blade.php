<div class="je-container container">
    @if(view()->exists('igniter-orange::includes.navs.account-menu'))
        <div class="je-account-shell">
            <div class="je-account-sidebar">
                @include('igniter-orange::includes.navs.account-menu', ['activePage' => 'account-gift-cards'])
            </div>
            <div>
                @include('rossinipaolo.giftcards::components.account')
            </div>
        </div>
    @else
        <div class="py-5">
            @include('rossinipaolo.giftcards::components.account')
        </div>
    @endif
</div>
