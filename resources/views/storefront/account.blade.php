<div class="container py-5">
    <div class="row g-4">
        @if(view()->exists('igniter-orange::includes.navs.account-menu'))
            <div class="col-lg-3">
                <div class="card border shadow-sm">
                    <div class="card-body">
                        @include('igniter-orange::includes.navs.account-menu', ['activePage' => 'account-gift-cards'])
                    </div>
                </div>
            </div>
            <div class="col-lg-9">
                @include('rossinipaolo.giftcards::components.account')
            </div>
        @else
            <div class="col-12">
                @include('rossinipaolo.giftcards::components.account')
            </div>
        @endif
    </div>
</div>
