<?php

declare(strict_types=1);

namespace Tamedevelopers\Validator\Traits;

use Tamedevelopers\Validator\Methods\Operator;
use Tamedevelopers\Validator\Methods\Datatype;
use Tamedevelopers\Validator\Methods\CsrfToken;
use Tamedevelopers\Validator\Methods\RuleIndicator;
use Tamedevelopers\Validator\Methods\GetRequestType;
use Tamedevelopers\Validator\Methods\ValidatorMethod;
use Tamedevelopers\Validator\Methods\ExceptionMessage;

trait ValidateSuccessTrait {

    /**
     * csrf_token
     *
     * @var string
     */
    private $csrf_token = '_token';
    
    /**
     * Validate Rules
     *
     * @return $this
     */
    private function validateRules()
    {
        return $this->submitInitialization($this->rules);
    }
    
    /**
     * Create Form Validation Data
     * 
     * @param  array $data
     * 
     * @return $this
     */
    private function submitInitialization(?array $data = [])
    {
        
        // only begin validation when submitted
        if(ValidatorMethod::isSubmitted())
        {
            // set to false
            $this->proceed = $this->flashVerify = false;
            
            /**
            * Set Message Error Type
            */
            $this->setMessageErrorType($this->config['errorType']);

            /**
            * Start csrf_token session
            */
            new CsrfToken($this->config['csrf']);

            /**
             * Check for Csrf Token before allow processing of form data
             * 
             * If Csrf Token is allowed to be used, then we Check if found along with form
             * Or If token not correct for encrypted token in the session
             */
            if($this->config['csrf'] && !GetRequestType::isGetRequest()){
                // set error to true
                $this->setErrorTrue();

                if(!$this->param->has($this->csrf_token)){
                    $this->message  = ExceptionMessage::csrfTokenNotFound();
                    return $this;
                } elseif(!CsrfToken::validateToken($this->param->{$this->csrf_token})){
                    $this->message  = ExceptionMessage::csrfTokenMismatch();
                    return $this;
                }
            }
            
            // start loop process
            foreach($data as $key => $message)
            {
                
                // create data types
                $ruleValidator = RuleIndicator::validate($key);

                /**
                * Configuration error
                */
                if($ruleValidator === "indicator")
                {
                    $this->setErrorTrue();
                    $this->message = ExceptionMessage::indicator();
                    break;
                }

                // Check response error from input flags
                $validateValue = Datatype::validate($ruleValidator);

                // update param data to resolved values
                $inputName  = $ruleValidator['input_name'];
                $dataType   = $ruleValidator['data_type'];

                // default message
                $notFoundMsg = ExceptionMessage::notFound($ruleValidator);
                $comparisonMsg = ExceptionMessage::comparison($ruleValidator);

                // input data
                $inputData = Datatype::getFormInput($inputName, $dataType);

                if($this->isDataTypeStringLength($dataType)){
                    $firstDataType = $this->getFirstInputOccurence($data, $inputName);

                    if($firstDataType){
                        $this->param[$inputName] = Datatype::getFormInput($inputName, $firstDataType);
                    } else{
                        $this->param[$inputName] = $inputData;
                    }
                } else{
                    $this->param[$inputName] = $inputData;
                }

                // get between file-error message and Normal form message
                $message = Datatype::normalizeMessage($message, $dataType, $inputName);

                // allowed errors handling type
                // if error is to be handled one by one
                if($this->config['errorType'] === false)
                {
                    // set error to true
                    $this->setErrorTrue();
                    
                    if($this->isDataTypeNotSet($validateValue, $dataType)){
                        $this->message = $message;
                        break;
                    }
                    elseif($this->isDataTypeNotFound($validateValue, $dataType)){
                        $this->message = $message;
                        break;
                    } else{

                        // set to false
                        $this->setErrorFalse(); 

                        //operator function checker
                        $this->config['operator'] = $this->operatorMethod($ruleValidator);

                        if($this->isOperatorError()){
                            $this->message = $comparisonMsg;
                            $this->setErrorTrue();
                            break;
                        }
                        else{
                            if(!is_null($this->config['operator']) && $this->config['operator']){
                                $this->message = $message;
                                $this->setErrorTrue();
                                break;
                            }
                        }
                    }
                }
                
                // if errors is to be handled as an array
                // multiple error handling 
                else {
                    // set error to true
                    $this->setErrorTrue();
                    
                    if($this->isDataTypeNotSet($validateValue, $dataType)){ 
                        if(!in_array($inputName, array_keys($this->message))){
                            $this->message[$inputName] = $message;
                        }
                    }
                    elseif($this->isDataTypeNotFound($validateValue, $dataType)){
                        if(!in_array($inputName, array_keys($this->message))){
                            $this->message[$inputName] = $message;
                        }
                    } else{
                        //operator function checker
                        $this->config['operator'] = $this->operatorMethod($ruleValidator);

                        // check error types
                        if($this->isOperatorError()){
                            $this->message[$inputName] = $comparisonMsg;
                            break;
                        }
                        elseif(!is_null($this->config['operator']) && $this->config['operator']){
                            if(!in_array($inputName, array_keys($this->message))){
                                $this->message[$inputName] = $message;
                            }
                        }
                        else{
                            // if no message error exist 
                            // meaning array count is 0
                            if(!count($this->message)){
                                $this->setErrorFalse();
                            }
                        }
                    }
                }
            }
            
            /**
            * if validation succeeds without error | 
            * set proceed value to | true
            */
            if(!$this->error){
                $this->proceed = $this->flashVerify = true;
            } 
            // error message on empty rules
            elseif(count($this->rules) === 0){
                $this->message  = ExceptionMessage::emptyRules();
            }
            
            return $this;
        }
        
        return $this;
    }

    /**
     * Get First Input Occurence
     *
     * @param mixed $data
     * @param mixed $inputName
     * @return mixed
     */
    private function getFirstInputOccurence($data, $inputName)
    {
        foreach($data as $key => $message){
            // data types
            $ruleValidator = RuleIndicator::validate($key);

            $dataType = $ruleValidator['data_type'];
            $validateInputName = $ruleValidator['input_name'];

            if($validateInputName === $inputName){
                return $dataType;
            }
        }

        return null;
    }

    /**
     * Get First Input Occurence
     *
     * @param string|null $dataType
     * @return bool
     */
    private function isDataTypeStringLength($dataType = null)
    {
        return in_array((string) $dataType, Operator::RULE_STRLEN, true);
    }
    
    /**
     * is Operator Error
     *
     * @return bool
     */
    private function isOperatorError()
    {
        if($this->config['operator'] === 'error'){
            return true;
        }

        return false;
    }
    
    /**
     * Check Data Type Not Set
     *
     * @param  mixed $type
     * @param  string|null $dataType
     * @return bool
     */
    private function isDataTypeNotSet($type, ?string $dataType = null)
    {
        // For boolean types, false is a valid value, not an error
        if (Datatype::boolComparison($dataType)) {
            return !is_bool($type);
        }

        // For non-boolean types, false means error
        if(($type === false || $type === '!isset')){
            return true;
        } 

        return false;
    }
    
    /**
     * isDataTypeNotFound
     *
     * @param  mixed $type
     * @param  string|null $dataType
     * @return bool
     */
    private function isDataTypeNotFound($type, ?string $dataType = null)
    {
        // For boolean types, false is a valid value, not an error
        if (Datatype::boolComparison($dataType)) {
            return !is_bool($type);
        }

        // For non-boolean types, false means error
        if(($type === false || $type === '!found')){
            return true;
        } 

        return false;
    }

    /**
     * Set error to true
     * 
     * @return void
     */
    private function setErrorTrue()
    {
        $this->error = true;
    }

    /**
     * Set error to false
     * 
     * @return void
     */
    private function setErrorFalse()
    {
        $this->error = false;
    }

    /**
     * Only ignore if validate metho, has been manually called
     *
     * @return mixed
     */
    private function ignoreIfValidatorHasBeenCalled()
    {
        if(!$this->isValidatedCalled){
            $this->validate();
        }
    }
    
}
