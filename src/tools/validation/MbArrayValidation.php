<?php

namespace MocaBonita\tools\validation;

use Exception;
use Illuminate\Support\Arr;


/**
 * Array validation class
 *
 * @author    Jhordan Lima <jhorlima@icloud.com>
 * @category  WordPress
 * @package   \MocaBonita\tools\validation
 *
 * @copyright Jhordan Lima 2017
 * @copyright Divisão de Projetos e Desenvolvimento - DPD
 * @copyright Núcleo de Tecnologia da Informação - NTI
 * @copyright Universidade Estadual do Maranhão - UEMA
 *
 * List of possible arguments for this class:
 *
 * @uses      $arguments['json'] (boolean) : Validate array as string json
 * @uses      $arguments['min'] (float) : Lower numbers of array elements
 * @uses      $arguments['max'] (float) : Larger numbers of array elements (it requires the $arguments['min'])
 * @uses      $arguments['callable'] (string | callable($value)) : Function to validate array elements
 * @uses      $arguments['filter'] (string|Closure) : Filter value with function or callback
 *
 */
class MbArrayValidation extends MbValidationBase
{
    /**
     * Implement validation
     *
     * @param mixed $value
     *
     * @param array $arguments
     *
     * @throws \Exception
     *
     * @return array $value
     */
    public function validate($value, array $arguments = [])
    {
        $min = Arr::get($arguments, 'min', false);
        $max = Arr::get($arguments, 'max', false);
        $callable = Arr::get($arguments, 'callable', false);
        $json = Arr::get($arguments, 'json', false);
        $filter = Arr::get($arguments, 'filter', false);

        if ($json && $this->isJson($value)) {
            $value = json_decode($value);
        }

        $isArray = is_array($value);

        if (!$isArray) {
            throw new Exception("The attribute '{$this->getAttribute()}' is not an array!");
        }

        $count = count($value);

        if ($min) {
            $min = intval($min);
        } else {
            $min = false;
        }

        if ($max) {
            $max = intval($max);
        } else {
            $max = false;
        }

        if ($min) {

            if ($count < $min) {
                throw new Exception("The attribute '{$this->getAttribute()}' must have at least '{$min}' element(s)!");
            } elseif ($max && $count > $max) {
                throw new Exception("The attribute '{$this->getAttribute()}' must have at most '{$max}' element(s)!");
            }
        }

        if ($callable) {
            $false = 0;

            if (is_string($callable) && function_exists($callable)) {
                foreach ($value as $item) {
                    if (!call_user_func($callable, $item)) {
                        $false++;
                    }
                }
            } elseif (is_callable($callable)) {
                foreach ($value as $item) {
                    if (!$callable($item)) {
                        $false++;
                    }
                }
            } else {
                throw new Exception("Could not apply the validation callable to the attribute '{$this->getAttribute()}'!");
            }

            if ($false > 0) {
                throw new Exception("{$false} element(s) of the attribute '{$this->getAttribute()}' failed validation!");
            }
        }

        if ($filter && $filter instanceof \Closure) {
            $value = $filter($value);
        } elseif ($filter) {
            $value = call_user_func($filter, $value);
        }

        return $value;
    }

    /**
     * Check if string is a json
     *
     * @param $string
     *
     * @return bool
     *
     * @throws Exception
     */
    protected function isJson($string)
    {
        if (!is_string($string)) {
            throw new Exception("The attribute '{$this->getAttribute()}' is not a valid JSON string!");
        }
        json_decode($string);

        return (json_last_error() == JSON_ERROR_NONE);
    }
}