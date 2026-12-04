<?php

namespace MocaBonita\tools\validation;

use Exception;
use Illuminate\Support\Arr;


/**
 * Object validation class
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
 * @uses      $arguments['instanceof'] (string | object) : Class instance
 * @uses      $arguments['filter'] (string|Closure) : Filter value with function or callback
 */
class MbObjectValidation extends MbValidationBase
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
     * @return object $value
     */
    public function validate($value, array $arguments = [])
    {
        $isObject = is_object($value);
        $instanceOf = Arr::get($arguments, 'instanceof', false);
        $filter = Arr::get($arguments, 'filter', false);

        if (!$isObject) {
            throw new Exception("The attribute '{$this->getAttribute()}' is not an object!");
        }

        if ($instanceOf) {
            if (is_string($instanceOf)) {
                //No needed
            } elseif (is_object($instanceOf)) {
                $instanceOf = get_class($instanceOf);
            } else {
                throw new Exception("The 'instanceof' argument of the attribute '{$this->getAttribute()}' is not valid!");
            }

            if (!$value instanceof $instanceOf) {
                throw new Exception("The attribute '{$this->getAttribute()}' is not an instance of '{$instanceOf}'!");
            }
        }

        if ($filter && $filter instanceof \Closure) {
            $value = $filter($value);
        } elseif ($filter) {
            $value = call_user_func($filter, $value);
        }

        return $value;
    }
}