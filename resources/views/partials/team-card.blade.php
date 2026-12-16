<div class="col-lg-3 col-md-4 col-sm-6">
    <div class="volunteer_wrapper">
        <div class="volunteer_img">
            <img src="{{ $member->portraitUrl() }}" alt="{{ $member->name }}" onerror="this.onerror=null;this.src='{{ asset('front/images/user-img.png') }}'">
        </div>
        <div class="volunteer_text">
            <h4>{{ $member->name }}</h4>
            <span>{{ $member->designation }}</span>
            @if(!empty($member->organization))
            <p>{{ $member->organization }}</p>
            @endif
        </div>
    </div>
</div>
