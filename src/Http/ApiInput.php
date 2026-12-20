<?php

declare(strict_types=1);

namespace App\Http;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class ApiInput
{
    public function __construct(private ValidatorInterface $validator)
    {
    }

    public function read(Request $request, array $fields): array
    {
        $data = $request->toArray();
        if (in_array(null, $data, true)) { throw new UnprocessableEntityHttpException('Les valeurs null ne sont pas acceptées ; omettre les champs facultatifs.'); }
        if (count($this->validator->validate($data, new Assert\Collection(fields: $fields))) > 0) {
            throw new UnprocessableEntityHttpException('Les champs fournis ne respectent pas le contrat.');
        }
        return $data;
    }

    public function page(Request $request): int
    {
        $page = filter_var($request->query->get('page', '1'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
        if ($page === false) {
            throw new UnprocessableEntityHttpException('Pagination invalide.');
        }
        return $page;
    }
}
