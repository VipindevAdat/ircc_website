@extends('layouts.app')
@section('head')
<style>
   .event-detail-container .table-bordered {
      border: 1px solid #c9ced6;
      border-collapse: collapse;
      background: #fff;
   }
   .event-detail-container .table-bordered > :not(caption) > * > * {
      border: 1px solid #c9ced6;
      padding: 12px 16px;
      color: #2b3445;
      background: #fff;
   }
   .event-detail-container .table-bordered > thead > tr > th {
      background: #e2664a;
      color: #fff;
      border-color: #e2664a;
      border-left-color: rgba(255, 255, 255, .35);
      border-right-color: rgba(255, 255, 255, .35);
      font-weight: 600;
   }
   .event-detail-container .table-bordered > thead > tr > th:first-child {
      border-left-color: #e2664a;
   }
   .event-detail-container .table-bordered > thead > tr > th:last-child {
      border-right-color: #e2664a;
   }
   /* Bootstrap adds a 2px currentColor line above every row group after the first (the dark line under the header). */
   .event-detail-container .table-bordered > :not(:first-child) {
      border-top: 0;
   }
   .event-detail-container .table-bordered > tbody > tr:nth-child(even) > td {
      background: #f6f7f9;
   }
</style>
@endsection
@section('content')
<main class="site-main">
            <!-- Inner Banner html start-->
   <section class="inner-banner-wrap">
      <div class="inner-baner-container" style="background-image: url(front/images/inner-banner-img-1.jpg);">
         <div class="container">
            <div class="inner-banner-content">
               <h1 class="inner-title">Guidelines</h1>
            </div>
         </div>
      </div>
   </section>

   <!-- Inner Banner html end-->
   <div class="career-detail-section">
      <div class="career-detail-inner">
         <div class="container">
            <div class="section-head  mt-4">
               {{-- <h2 class="section-title">Will announce soon..</h2> --}}
               <div class="row">
                  <div class="col-lg-8 primary right-sidebar">
                     <div class="event-detail-container">
                        <div class="row">  
                           <div class="col-lg-6" > 
                              <h3>Registration Guidelines</h3>
                           </div>
                        </div>
                        <div class="card-body">
                           <div class="sub-title">Eligibility</div>
                           <p>To be eligible to register for the conference, participants must meet the following criteria:</p>
                           <ul>
                              <li>Be between the ages of 5 and 18 years old on the date of the conference.</li>
                              <li>Participants are grouped into 4 <strong>Grade Categories</strong>:
                                 <ul>
                                    <li><strong>Elementary School</strong> &mdash; 1st Grade to 5th Grade</li>
                                    <li><strong>Middle School</strong> &mdash; 6th Grade to 8th Grade</li>
                                    <li><strong>High School</strong> &mdash; 9th Grade to 12th Grade</li>
                                    <li><strong>Special School</strong> &mdash; No age restrictions</li>
                                 </ul>
                              </li>
                              <li>Participants from every Grade Category can submit under any Submission Type (see Abstract Guidelines).</li>
                              <li>Be able to understand and follow the conference proceedings in English.</li>
                              <li>Have the permission of their parents or guardians to attend the conference.</li>
                           </ul>

                           <div class="sub-title" style="padding-top:20px;">Registration Deadline</div>
                           <ul>
                              <li>The registration will be officially open from December 7th, 2026.</li>
                              <li>The early bird registration deadline for the conference will be March 15th, 2027. Participants are encouraged to register early to ensure their place at the conference.</li>
                              <li>Abstract submissions will close on February 28th, 2027.</li>
                              <li>Limited seats are available for the conference and participants are allotted on a first come-first served basis.</li>
                              <li>Payment should be made only to the provided GYRA account.</li>
                              <li>Please avoid duplicate registration. No refunds will be entertained.</li>
                           </ul>
                           <p><strong>The registration fee is defined as follows.</strong> The early bird fee applies until March 15th, 2027.</p>
                           <div class="table-responsive">
                              <table class="table table-bordered">
                                 <thead>
                                    <tr><th>Participant type</th><th>Early bird fee</th><th>Regular fee</th></tr>
                                 </thead>
                                 <tbody>
                                    <tr><td>GYRA student</td><td>1000</td><td>1500</td></tr>
                                    <tr><td>Adult (GYRA member)</td><td>1000</td><td>1500</td></tr>
                                    <tr><td>Non-GYRA student</td><td>2000</td><td>2500</td></tr>
                                    <tr><td>Adult (non-GYRA)</td><td>2000</td><td>2500</td></tr>
                                 </tbody>
                              </table>
                           </div>

                           <div class="sub-title" style="padding-top:20px;">Registration Process</div>
                           <ul>
                              <li>The registration process should be done by a teacher/guardian. The registered user is considered a participant of the conference.</li>
                              <li>Each registration can have maximum 10 additional participants including students and guests. If you have more than 10 participants, make additional registrations.</li>
                              <li>A team submitting an abstract can have 1-10 students. All student participants should register online under the teacher/guardian as a team. A teacher/guardian is mandatory for each team.</li>
                              <li>We are not accepting any registrations by email, Phone call, or postal mail. Only the Online Registration method is accepted.</li>
                              <li>Once the registration is submitted successfully an automated email will be generated and sent to the registered e-mail address of the teacher/guardian. Please check your spam folder if you do not find the email. Also, add ignite@ircc.world to your contacts to get all updates properly.</li>
                           </ul>

                           <div class="sub-title" style="padding-top:20px;">Abstract Submission Process</div>
                           <ul>
                              <li>It is mandatory to register for the conference to submit the abstract for a poster/oral presentation.</li>
                              <li>When submitting an abstract, select the <strong>Grade Category</strong>, <strong>Research Domain</strong> and <strong>Submission Type</strong>, and complete the form for that Submission Type.</li>
                              <li>Every abstract form asks whether you would like to opt for a poster presentation (Yes/No). If you answer No, you may still be assigned to a poster presentation after the review. Oral presentation cannot be requested.</li>
                              <li>The scientific committee will review the submitted abstract and determine whether it qualifies for a poster or oral presentation.</li>
                              <li>The decision of the scientific committee regarding the presentation format will be final.</li>
                              <li><strong>Note: Submitting a paper is not necessary to attend the conference.</strong></li>
                           </ul>

                           <div class="sub-title" style="padding-top:20px;">Inquiries</div>
                           <ul>
                              <li>In case of any queries, write to ignite@ircc.world or call. Inquiries through email will be preferred.</li>
                              <li>Phone calls regarding IRCC'27 are directed to +91 9497084024. Phone inquiries should be limited between 5 PM to 8 PM IST.</li>
                           </ul>

                           <div class="sub-title" style="padding-top:20px;">Disclaimer</div>
                           <p>By attending the conference, participants consent to be photographed or recorded for use on the organization's YouTube channel and social media. Please inform the organizers in advance if you have any concerns.</p>
                       </div>

                       <h3>Abstract Guidelines</h3>
                       <div class="card-body">
                           <p>An abstract in a conference is a summary of a research study or presentation, highlighting its objectives, methods, and key findings, used to inform attendees and reviewers about the content of the work.</p>
                           <p>All students who want to present their research work at IRCC'27 are required to submit an abstract through the website.</p>
                           <p>Each abstract is described by three choices: the <strong>Grade Category</strong> (Elementary, Middle, High or Special School), the <strong>Research Domain</strong> (such as Engineering, Life Sciences or Basic Sciences) and the <strong>Submission Type</strong>.</p>

                           <div class="sub-title" style="padding-top:20px;">Submission Types</div>
                           <p>Select the Submission Type that matches how far your work has progressed. Each type has its own form.</p>
                           <div class="table-responsive">
                              <table class="table table-bordered">
                                 <thead>
                                    <tr><th>Submission Type</th><th>What it is</th><th>Choose it if</th></tr>
                                 </thead>
                                 <tbody>
                                    <tr><td>Conceptual</td><td>An idea or proposal explained clearly, without new experimental results</td><td>You have a research idea and want to present its reasoning</td></tr>
                                    <tr><td>Literature Review</td><td>A summary of what existing studies say about a topic</td><td>You have read widely on a topic and can report what you found</td></tr>
                                    <tr><td>Work in Progress</td><td>An ongoing project with a problem, hypothesis and progress so far</td><td>You have started your research but are not finished</td></tr>
                                    <tr><td>Full Paper</td><td>A completed study with methods, experiments, results and conclusions</td><td>You have finished your research and can report the results</td></tr>
                                 </tbody>
                              </table>
                           </div>

                           <div class="sub-title" style="padding-top:20px;">Abstract preparation & submission</div>
                           <ul>
                              <li>Each Submission Type has its own form. Every abstract should have a title, abstract content, and references (for a Literature Review, the main references).</li>
                              <li>An appropriate Research Domain and Submission Type should be selected for each submission.</li>
                              <li>Every form asks whether you would like to opt for a poster presentation (Yes/No). If you answer No, you may still be assigned to a poster presentation after the review. Oral presentation cannot be requested.</li>
                              <li>Submissions can only be made through the website after creating an account.</li>
                              <li>At least one student who is an author of the submission should be registered for the conference.</li>
                              <li>The teacher/guardian who is registering the team will be the corresponding author for the abstract. All communications regarding the abstract will be sent to the registered email address.</li>
                              <li>A registered user can only submit one abstract using one email ID.</li>
                              <li>No option to upload a document will be provided. All abstracts should be submitted through the web portal.</li>
                              <li>Abstracts submitted after the deadline will not be considered.</li>
                           </ul>
                           <p>The form shows only the fields for the selected Submission Type. Numbers are maximum word counts, and a dash means the field does not appear.</p>
                           <div class="table-responsive">
                              <table class="table table-bordered">
                                 <thead>
                                    <tr><th>Field</th><th>Conceptual</th><th>Literature Review</th><th>Work in Progress</th><th>Full Paper</th></tr>
                                 </thead>
                                 <tbody>
                                    <tr><td>Abstract title</td><td>Yes</td><td>Yes</td><td>Yes</td><td>Yes</td></tr>
                                    <tr><td>Abstract content</td><td>250</td><td>250</td><td>250</td><td>250</td></tr>
                                    <tr><td>Number of papers reviewed</td><td>&mdash;</td><td>Yes</td><td>&mdash;</td><td>&mdash;</td></tr>
                                    <tr><td>Main references</td><td>&mdash;</td><td>Yes</td><td>&mdash;</td><td>&mdash;</td></tr>
                                    <tr><td>Problem statement</td><td>&mdash;</td><td>&mdash;</td><td>100</td><td>100</td></tr>
                                    <tr><td>Hypothesis</td><td>&mdash;</td><td>&mdash;</td><td>100</td><td>100</td></tr>
                                    <tr><td>Progress till now</td><td>&mdash;</td><td>&mdash;</td><td>300</td><td>&mdash;</td></tr>
                                    <tr><td>Methodology</td><td>&mdash;</td><td>&mdash;</td><td>&mdash;</td><td>300</td></tr>
                                    <tr><td>Experiments</td><td>&mdash;</td><td>&mdash;</td><td>&mdash;</td><td>300</td></tr>
                                    <tr><td>Results and analysis</td><td>&mdash;</td><td>&mdash;</td><td>&mdash;</td><td>500</td></tr>
                                    <tr><td>Conclusions</td><td>&mdash;</td><td>&mdash;</td><td>&mdash;</td><td>200</td></tr>
                                    <tr><td>References</td><td>Yes</td><td>&mdash;</td><td>Yes</td><td>Yes</td></tr>
                                 </tbody>
                              </table>
                           </div>

                           <div class="sub-title" style="padding-top:20px;">Abstract judging criteria</div>
                           <ul>
                              <li>Abstracts will be evaluated for their quality by the scientific review committee.</li>
                              <li>A limited number of abstracts will be selected for oral/platform presentation at the conference in each Grade Category. Other eligible abstracts will be considered for poster presentation. Your answer to the poster question is a preference only; the committee makes the final decision.</li>
                              <li>The abstracts will be judged based on the research methodology rather than the research area, and against what their Submission Type requires.</li>
                              <li>The Grade Category of the presentation will be determined by the Grade Category of the student authors registered for the conference. The Grade Category of the seniormost student author will define the presentation's Grade Category.</li>
                              <li>The abstracts that do not meet the guidelines will be rejected. Please follow the guidelines properly.</li>
                           </ul>

                           <div class="sub-title" style="padding-top:20px;">Abstract template</div>
                           <p>An abstract is an outline/brief summary of your paper and your whole project. A template for each Submission Type will be available on this page (to be confirmed).</p>
                       </div>
      
                     </div>
                  </div>
                  <div class="col-lg-4 secondary">
                           <div class="sidebar">
                                          
                              <div class="widget widget-bg information-content widget-bg-image text-center" style="background-image: url(front/images/unbound-img23.jpg);">
                                 <h3>View Abstract template</h3>
                                 <p>An abstract is an outline/brief summary of your paper and your whole project.</p>
                                 <a id="abstractTemplate" data-bs-toggle="modal" href="#abstractTemplateModal"  data-backdrop="static" data-keyboard="false" class="button-round">VIEW</a>
                              </div>
                             
                        @if ($user && $abstract)
                           
                        @elseif ($user)
                           <div class="widget-bg upload-widget text-center">
                              <div class="widget-icon">
                                 <i class="fas fa-file-invoice"></i>
                              </div>
                              <h3>Send us your Abstract</h3>
                              <a href="{{route('accounts.dashboard')}}" class="button-round">Add Abstract</a>
                           </div>
                        @else
                           <div class="widget-bg upload-widget text-center">
                              <div class="widget-icon">
                                 <i class="fas fa-file-invoice"></i>
                              </div>
                              <h3>Send us your Abstract</h3>
                              <span class="or-style">OR</span>
                              @if(optional($settings->where('code','registration_status')->first())->value==1)
                                 <a href="{{route('login')}}" class="button-round">Register</a>
                              @endif
                           </div>   
                        @endif        
                           </div>
                        </div>
               </div>
            </div>
         </div>
      </div>
   </div>
</main>
<div class="modal fade" id="abstractTemplateModal" tabindex="-1" role="dialog" aria-labelledby="abstractTemplateModalLabel" aria-hidden="true">
  
  <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
 <div class="modal-content register-content">
 <div class="modal-header">
 <h3 class="modal-title" id="exampleModalLabel2">Abstract Template</h3>
 <button type="button" class="close modal-close" data-dismiss="modal" aria-label="Close"> <span aria-hidden="true">&times;</span> </button> 
 </div>
 <div class="modal-body">

 
 <iframe src="{{url('front/pdf/abstract-template1205.pdf')}}" style="width:100%; height:600px;" frameborder="0"></iframe>
          
 </div>
 
 
 </div>
 </div>
</div>
@endsection
@section('script')
<script>
$(document).ready(function() {
   
   $(document).on('click', '#abstractTemplate', function() {
          $('#abstractTemplateModal').modal('show');
               
      });
      $(document).on('click', '.modal-close', function() {
          $('#abstractTemplateModal').modal('hide');
                 
      });

    });
</script>
@endsection
