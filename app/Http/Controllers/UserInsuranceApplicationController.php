<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Business;
use App\Models\User;
use App\Models\UserInsuranceApplication;
use App\Models\InsuranceApplicationStatus;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class UserInsuranceApplicationController extends Controller
{
    //

    public function apply(Request $request,$user_id,$business_id)
    
    {
        try {
            $validator = Validator::make($request->all(), [
                "membership_no" => "required",
                'application_type'=>'required'
            ]);

            if($validator->fails()) {
                return $this->returnJsonResponse(false, 'Validation failed.', ["errors" => $validator->errors()->toJson()]);
            }

           $membership_no=$request->membership_no;
           $user=User::findorfail($user_id);
           $business=Business::find($business_id);
           $nida=$request->nida;
           $application_type=$request->application_type;

           if($application_type=='verification'){
           $user_insurance_application=UserInsuranceApplication::create([
                'user_id'=>$user->id,
                'business_id'=>$business->id,
                'membership_no'=>$membership_no,
                'nida'=>$nida,
                'application_type'=>'Verification',
                'status'=>'Applied'
            ]);
        }elseif($application_type='new'){
           
            $user_insurance_application=UserInsuranceApplication::create([
                'user_id'=>$user->id,
                'business_id'=>$business->id,
                'membership_no'=>$membership_no,
                'first_name'=>$request->first_name,
                'middle_name'=>$request->middle_name,
                'last_name'=>$request->last_name,
                'img_url'=>$request->img_url,
                'nida'=>$nida,
                'application_type'=>'New',
                'status'=>'Applied'
            ]);

        }
            InsuranceApplicationStatus::create([
            'user_insurance_application_id'=>$user_insurance_application->id,
             'status'=>'Applied'
            ]);

            return $this->returnJsonResponse(true, 'Success', $user_insurance_application);

        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            return $this->returnJsonResponse(false, $exception->getMessage(), []);
        }

    }

    public function application_verification($application_id)
    {
        try {
              $user_insurance_application=UserInsuranceApplication::findorfail($application_id);
              $verification_type=$request->verification;
              if($verification_type=='accept'){
                    $status='Accepted';
              }elseif($verification_type=='rejected')
              {
                $status='Rejected';
              }

              $user_insurance_application->update([
                'status'=>$status
              ]);

              $user_insurance_application->order_status->last()->update([
                'flag'=>'passed'
               ]);
              $order_statuses=InsuranceApplicationStatus::create([
                'user_insurance_application_id'=>$user_insurance_application->id,
                 'status'=>$status
                ]);
    
                return $this->returnJsonResponse(true, 'Success', $user_insurance_application);
               
        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            return $this->returnJsonResponse(false, $exception->getMessage(), []);
        }
    }



    public function requests(Request $request)

    {

        $user_type=$request->user_type;
        $user_id=$request->user_id;
        $business_id=$request->business_id;
        $verification_type=$request->verification_type;

        try {
     
            if($verification_type=='new'){
                $statuses=['New']; 
              }elseif($verification_type=='past')
              {
                $statuses=['Rejected','Cancelled','Accepted'];
              }else{
            
                return $this->returnJsonResponse(true, 'Success', []);
              }
        
            if($user_type=='user'){
            $user_insurance_applications=UserInsuranceApplication::where('user_id',$user_id)
            ->whereIn('status',$statuses)->get();
            }elseif($user_type=='business')
            {
            $business = Business::findorfail($business_id);
            $user_insurance_applications=UserInsuranceApplication::where('business_id',$business_id)
            ->whereIn('status',$statuses)->get();  
            }else{
            return $this->returnJsonResponse(true, 'Success', []);
            }
            
            if ($user_insurance_applications->count()) {
            
            $all_status=[];
            foreach ($user_insurance_applications as $user_insurance_application) {
                $insurances_status = $user_insurance_application->insurance_status;
            
                foreach ($insurances_status as $statuses) {
            
                    $all_status[] = [
                        'time' => date("g:i a", strtotime($statuses->created_at)),
                        'status' => $statuses->status,
                    ];
            
                }
               
                }
            
                $insurance_number=generate_report_number('ORD', $user_insurance_application->id, 5);
            
                $response[] = [
                    'id'=>$user_insurance_application->id,
                    'insurance_status'=>$user_insurance_application->status,
                    'aplication_number' =>$insurance_number,
                    'application_created' => date("j F", strtotime($user_insurance_application->created_at)),
                    'application_statuses' => $all_status,
                    'business'=>$user_insurance_application->business->name,
                    'user'=>$user_insurance_application->user->first_name.' '.$user_insurance_application->user->last_name,
                ];
            
            }
            return $this->returnJsonResponse(true, 'Success', $response);

    } catch (\Exception $exception) {

        Log::error($exception->getMessage());
        Log::error($exception->getTraceAsString());
        return $this->returnJsonResponse(false, $exception->getMessage(), []);

       }
    }
}
