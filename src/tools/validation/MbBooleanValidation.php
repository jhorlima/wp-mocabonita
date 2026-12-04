<?php

namespace MocaBonita\tools\validation;

use Exception;
use Illuminate\Support\Arr;


/**
 * Boolean validation class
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
 * @uses      $arguments['int'] (boolean) : Validate if value is boolean by integer
 */
class MbBooleanValidation extends MbValidationBase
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
     * @return boolean $value
     */
    public function validate($value, array $arguments = [])
    {
        $int = Arr::get($arguments, 'int', false);
        $isBool = is_bool($value);

        if (!$isBool && !$int) {
            throw new Exception("The attribute '{$this->getAttribute()}' is not a boolean!");

        } elseif(!$isBool && $int){
            $value = is_numeric($value) && $value > 0;
        }

        return (bool) $value;
    }
}