<?php

namespace App\Services\ApiDocs;

use App\Http\Controllers\Controller;
use Dedoc\Scramble\Infer\Extensions\Event\MethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\MethodReturnTypeExtension;
use Dedoc\Scramble\Support\Type\ArrayItemType_;
use Dedoc\Scramble\Support\Type\ArrayType;
use Dedoc\Scramble\Support\Type\Generic;
use Dedoc\Scramble\Support\Type\IntegerType;
use Dedoc\Scramble\Support\Type\KeyedArrayType;
use Dedoc\Scramble\Support\Type\Literal\LiteralBooleanType;
use Dedoc\Scramble\Support\Type\Literal\LiteralIntegerType;
use Dedoc\Scramble\Support\Type\NullType;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\StringType;
use Dedoc\Scramble\Support\Type\Type;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Teaches Scramble the shape of the `{success, message, data, meta}` envelope built by
 * {@see Controller::successResponse()} and {@see Controller::errorResponse()}, so the API docs
 * show the real `data` schema of every endpoint instead of an opaque value.
 */
class SuccessResponseTypeExtension implements MethodReturnTypeExtension
{
    public function shouldHandle(ObjectType $type): bool
    {
        return $type->isInstanceOf(Controller::class);
    }

    public function getMethodReturnType(MethodCallEvent $event): ?Type
    {
        return match ($event->name) {
            'successResponse' => $this->successResponseType($event),
            'errorResponse' => $this->errorResponseType($event),
            default => null,
        };
    }

    protected function successResponseType(MethodCallEvent $event): Type
    {
        $data = $event->getArg('data', 0, new NullType);

        $items = [
            new ArrayItemType_('success', new LiteralBooleanType(true)),
            new ArrayItemType_('message', $event->getArg('message', 1, new StringType)),
            new ArrayItemType_('data', $data),
        ];

        if ($data instanceof ObjectType && $data->isInstanceOf(ResourceCollection::class)) {
            $items[] = new ArrayItemType_('meta', new KeyedArrayType([
                new ArrayItemType_('current_page', new IntegerType),
                new ArrayItemType_('per_page', new IntegerType),
                new ArrayItemType_('total', new IntegerType),
                new ArrayItemType_('last_page', new IntegerType),
            ]), isOptional: true);
        }

        return new Generic(JsonResponse::class, [
            new KeyedArrayType($items),
            $event->getArg('status', 2, new LiteralIntegerType(200)),
            new ArrayType,
        ]);
    }

    protected function errorResponseType(MethodCallEvent $event): Type
    {
        return new Generic(JsonResponse::class, [
            new KeyedArrayType([
                new ArrayItemType_('success', new LiteralBooleanType(false)),
                new ArrayItemType_('message', $event->getArg('message', 0, new StringType)),
                new ArrayItemType_('errors', new ArrayType(new ArrayType(new StringType), new StringType), isOptional: true),
            ]),
            $event->getArg('status', 1, new LiteralIntegerType(400)),
            new ArrayType,
        ]);
    }
}
