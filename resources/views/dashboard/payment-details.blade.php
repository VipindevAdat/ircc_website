@php
    // Ensure payment_summary has all required keys with defaults
    if (!isset($payment_summary)) {
        $payment_summary = [
            'amountPayable' => '0.00',
            'paidAmount' => '0.00',
            'amountPerHead' => '0.00',
            'subTotal' => '0.00',
            'amountPayable' => '0.00'
        ];
    }
    $payment_summary['amountPayable'] = $payment_summary['amountPayable'] ?? '0.00';
    $payment_summary['studentAmountPayable'] = $payment_summary['studentAmountPayable'] ?? '0.00';
    $payment_summary['adultAmountPayable'] = $payment_summary['adultAmountPayable'] ?? '0.00';
    $payment_summary['paidAmount'] = $payment_summary['paidAmount'] ?? '0.00';
    $payment_summary['amountPerHead'] = $payment_summary['amountPerHead'] ?? '0.00';
    $payment_summary['subTotal'] = $payment_summary['subTotal'] ?? '0.00';
@endphp
<h4>Payment Details</h4>
    <div>
        <div id="payment-info" class="mt-3" style="display: {{ $user->participants->isEmpty() ? 'block' : 'none' }}">
            <div style="font-size: 16px; color: #333; text-align: center;">
                <p>
                    Once you add all participants, proceed with payment.<br>
                    <strong>Pricing:</strong> Student Participants: Rs. {{ $payment_summary['studentPrice'] ?? number_format((float) config('ircc.student_price_early', 150), 2) }} | Adult Attendees: Rs. {{ $payment_summary['adultPrice'] ?? '50.00' }}
                </p>
            </div>
        </div>
        <div id="amount-payable-box" class="amount-payable-box row d-flex justify-content-around mt-3">
            @if(isset($payment_summary['amountPayable']) && $payment_summary['amountPayable'] > 0)
                <!-- <div id="payment">
                    @if(!$payments->isEmpty())
                        <p style="margin-bottom: 15px">
                            <span>Amount Paid</span>
                            <span class="float-end">Rs. {{ $payment_summary['paidAmount'] }}</span>
                        </p>
                    @endif
                    <p style="font-size: 16px; margin-bottom: 15px">
                        <span>Amount Per Participant</span>
                        <span class="float-end">Rs. {{ $payment_summary['amountPerHead'] }}</span>
                    </p>
                    @if($participantCount>0)
                    <p>
                    <span>Number of Participants</span>
                    <span id="participant-count" class="float-end">{{ $participantCount }}</span>
                    </p>
                    @php $pendingCount=$participantCount - $paidParticipantCount;@endphp
                    @if($pendingCount>0)
                    <p style="margin: 0;">
                        <span>Payment Pending For</span>
                        <span id="pending-participant-count" class="float-end">{{ $participantCount - $paidParticipantCount }}</span>
                    </p>
                    @endif
                    @endif
                    @if($payments->isEmpty())
                        <hr style="margin: 10px 0; border-top: 2px solid #f15b43;">
                        @if($payment_summary['subTotal']>0)
                        <p style="margin: 0;">
                            <span style="font-size: 16px; font-weight: bold;">Sub Total</span>
                            <span id="dynamic-total-amount" class="float-end">Rs. {{ $payment_summary['subTotal'] }}</span>
                        </p>
                        @endif
                        <p style="margin: 0; font-size: 16px;">
                            <span>Registered user Fee <span style="font-size: 12px"> ( {{$user->email}} )</span></span> 
                            <span class="float-end">+ Rs. {{ number_format($registrationFee,2) }}</span>
                        </p>
                        @if($payment_summary['paidAmount']>0)
                        <p style="margin: 0; font-size: 16px;">
                            <span>Amount Paid <span style="font-size: 12px"></span></span> 
                            <span class="float-end">- Rs. {{ $payment_summary['paidAmount'] }}</span>
                        </p>
                        @endif
                        <hr style="margin: 10px 0; border-top: 2px solid #f15b43;">
                        <p style="margin-bottom: 10px; font-size: 18px; font-weight: bold;">
                            <span>Total Amount Payable</span>
                            <span class="float-end">Rs. {{ $payment_summary['amountPayable'] }}</span>
                        </p>
                    @else
                        <hr style="margin: 10px 0; border-top: 2px solid #f15b43;">
                        @if($payment_summary['subTotal']>0)
                        <p style="margin: 0;">
                            <span style="font-size: 16px; font-weight: bold;">Sub Total</span>
                            <span id="dynamic-total-amount" class="float-end">Rs. {{ $payment_summary['subTotal'] }}</span>
                        </p>
                        @endif
                        <p style="margin: 0; font-size: 16px;">
                            <span>Registered user Fee <span style="font-size: 12px"> ( {{$user->email}} )</span></span> 
                            <span class="float-end">+ Rs. {{ number_format($registrationFee,2) }}</span>
                        </p>
                        @if($payment_summary['paidAmount']>0)
                        <p style="margin: 0; font-size: 16px;">
                            <span>Amount Paid <span style="font-size: 12px"></span></span> 
                            <span class="float-end">- Rs. {{ $payment_summary['paidAmount'] }}</span>
                        </p>
                        @endif
                        <hr style="margin: 10px 0; border-top: 2px solid #f15b43;">
                        <p style="margin-bottom: 10px; font-size: 18px; font-weight: bold;">
                            <span>Total Amount Payable</span>
                            <span class="float-end">Rs. {{ $payment_summary['amountPayable'] }}</span>
                        </p>
                    @endif
                </div> -->
                <div id="payment">
                    @if(!$payments->isEmpty())
                        <p style="margin-bottom: 15px">
                            <span>Amount Paid</span>
                            <span class="float-end">Rs. {{ $payment_summary['paidAmount'] ?? '0.00' }}</span>
                        </p>
                    @endif
                    <hr style="margin: 10px 0; border-top: 2px solid #f15b43;">
                    <p style="margin-bottom: 10px; font-size: 18px; font-weight: bold;">
                        <span>Total Amount Payable</span>
                        <span class="float-end">Rs. {{ $payment_summary['amountPayable'] ?? '0.00' }}</span>
                    </p>
                    {{-- Pricing breakdown is shown only on the Make Payment page --}}

                    <!-- Givebutter Fee Information Image + Important Notice -->
                    @if(isset($payment_summary['amountPayable']) && (float)str_replace(',', '', $payment_summary['amountPayable']) > 0)
                    <div class="mb-3" style="text-align: center; margin: 20px 0;">
                        @php
                            $imagePath = public_path('uploads/images/givebutter-fee-info.png');
                            $imageUrl = file_exists($imagePath) ? url('uploads/images/givebutter-fee-info.png') : null;
                        @endphp
                        @if($imageUrl)
                        <img src="{{ $imageUrl }}" 
                             alt="Givebutter Fee Information - Uncheck 'I want to cover fees' and set Additional Donation to $0" 
                             style="max-width: 100%; width: 100%; max-width: 600px; height: auto; border-radius: 8px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1); display: block; margin: 0 auto;">
                        @endif
                    </div>
                    <div class="mb-3" style="text-align: center; margin: 10px 0 20px 0;">
                        <div style="margin-top: 4px; padding: 12px 16px; border-radius: 8px; background: #F15B43; border: 1px solid #CB4B36; display: inline-block; text-align: left; max-width: 700px;">
                            <p style="margin: 0; font-size: 14px; color: #ffffff; font-weight: 600;">
                                <i class="fas fa-exclamation-triangle" style="color: #ffffff; margin-right: 6px;"></i>
                                Important: To avoid extra charges on Givebutter, please:
                            </p>
                            <ul style="margin: 8px 0 0 22px; padding: 0; font-size: 14px; color: #ffffff;">
                                <li><strong>Uncheck</strong> the option <strong>"I want to cover fees"</strong></li>
                                <li>Set <strong>"Additional Donation"</strong> to <strong>$0</strong></li>
                            </ul>
                        </div>
                    </div>
                    @endif

                    <div class="d-flex justify-content-end align-items-center mt-3">
                        <a href="javascript:void(0);" class="dynamic-link button-round reg_register make_payment"
                            data-url="{{ route('payment.index') }}" data-class="link-payment" id="make_payment">Make Payment</a>
                    </div>
                </div>
            @else
                @php
                    $paidAmountValue = isset($payment_summary['paidAmount']) ? (float)str_replace(',', '', $payment_summary['paidAmount']) : 0;
                    $amountPayableValue = isset($payment_summary['amountPayable']) ? (float)str_replace(',', '', $payment_summary['amountPayable']) : 0;
                    $hasPayment = $paidAmountValue > 0;
                    $hasParticipants = $participantCount > 0;
                    $isFullyPaid = $amountPayableValue == 0;
                    // Only show payment completion message if there are participants AND payment was made AND amount payable is 0
                    $shouldShowPaymentMessage = $hasParticipants && $hasPayment && $isFullyPaid;
                @endphp
                @if($shouldShowPaymentMessage)
                    <div class="col-md-12" id="payment-done">
                        <p style="font-size: 18px; color: green; font-weight: bold; text-align: center; width: 100%;">
                            No payment due. Thank you!
                        </p>
                        <div class="row d-flex justify-content-center mt-3">
                            <div class="col-md-6" style="display: flex; justify-content: center;">
                                <p style="font-weight: bold;">Amount Paid: Rs. {{ $payment_summary['paidAmount']}}</p>
                            </div>
                          
                        </div>
                        @if(\App\Models\AbstractSubmission::canOpenFromDashboard($user->id))
                            <div class="col-md-12 d-flex justify-content-center align-items-center mt-3 mb-3">
                                <a href="javascript:void(0);" class="dynamic-link button-round reg_register"
                                    data-url="{{ route('abstract.create') }}"  data-class="link-abstract"
                                    >{{ \App\Models\AbstractSubmission::dashboardAbstractNavLabel($user->id) }}</a>
                            </div>
                        @endif
                    </div>
                @endif
            @endif
        </div>
    </div>

<script>
    $(document).ready(function (){
        $('.make_payment').on('click', function (e) {
        $("html, body").animate({ scrollTop: $(document).height()-1200 }, 1000);
        });

        // dynamic-link handler is managed by the parent page (index.blade.php) via event delegation

        const amountPerParticipant = {{ ($amountPerHead ?? 0) }};
        let participantCount = {{ $participantCount ?? 0 }};
        let paidParticipantCount = {{ $paidParticipantCount ?? 0 }};
        let totalAmount = (participantCount - paidParticipantCount) * amountPerParticipant;

        // if (totalAmount == 0) {
        //     $('#payment-done').show();
        //     $('#payment').hide();
        // } else {
        //     if (participantCount == 0){
        //         $('#payment-info').show()
        //     }else {
        //         $('#payment').show();
        //         $('#payment-done').hide();
        //     }
        // }

        function updatePaymentSection() {
            $('#participant-count').text(participantCount-paidParticipantCount);
            $('#dynamic-total-amount').text('Rs. ' + totalAmount);
            $('#payment').toggle(totalAmount !== 0);
            $('#payment-done').toggle(totalAmount == 0);
            $('#payment-info').toggle(participantCount ==0)
        }

    });
</script>
