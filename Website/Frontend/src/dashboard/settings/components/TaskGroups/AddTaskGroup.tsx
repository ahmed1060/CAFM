import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { Button, Field, HStack, Input } from "@chakra-ui/react";
import { useState } from "react";
import { useForm } from "react-hook-form";
import { FaPlus } from "react-icons/fa6";
import { useTranslation } from "react-i18next";
import { useAddTaskGroup } from "../../hooks/taskGroupsMutations";

interface AddTaskGroupProps {
  isOpen?: boolean;
  setIsOpen?: (open: boolean) => void;
  showButton?: boolean;
}

interface FormValues {
  name: string;
  name_ar: string;
  order: number;
}

export default function AddTaskGroup({
  isOpen: controlledIsOpen,
  setIsOpen: setControlledIsOpen,
  showButton = true,
}: AddTaskGroupProps) {
  const { t } = useTranslation(["settings", "validation"]);
  const [internalIsOpen, setInternalIsOpen] = useState(false);

  const isControlled = controlledIsOpen !== undefined;
  const isOpen = isControlled ? controlledIsOpen : internalIsOpen;
  const setIsOpen = (open: boolean) => {
    if (isControlled && setControlledIsOpen) {
      setControlledIsOpen(open);
    } else {
      setInternalIsOpen(open);
    }
  };

  const { mutate, isPending } = useAddTaskGroup();

  const {
    handleSubmit,
    register,
    reset,
    formState: { errors },
  } = useForm<FormValues>({
    defaultValues: {
      name: "",
      name_ar: "",
      order: 1,
    },
  });

  const onSubmit = (data: FormValues) => {
    const payload = {
      name: {
        en: data.name.trim(),
        ar: data.name_ar.trim(),
      },
      order: Number(data.order),
    };

    mutate(payload, {
      onSuccess: () => {
        setIsOpen(false);
        reset({ name: "", name_ar: "", order: 1 });
      },
    });
  };

  return (
    <>
      {showButton && (
        <Button
          size="xs"
          variant="outline"
          onClick={() => setIsOpen(true)}
          disabled={isPending}
        >
          <FaPlus />
          {t("settings:actions.add_task_group", {
            defaultValue: "Add Task Group",
          })}
        </Button>
      )}

      <BaseDialog
        title={t("settings:task_groups.create_button", {
          defaultValue: "Add Task Group",
        })}
        description={t("settings:task_groups.description", {
          defaultValue:
            "Create a new task group to organize tasks in checklists.",
        })}
        open={isOpen}
        onOpenChange={(details) => {
          setIsOpen(details.open);
          if (!details.open) {
            reset();
          }
        }}
      >
        <form onSubmit={handleSubmit(onSubmit)}>
          <Field.Root invalid={!!errors.name}>
            <Field.Label>
              {t("settings:task_groups.name_en", {
                defaultValue: "Group Name (English)",
              })}{" "}
              *
            </Field.Label>
            <Input
              variant="subtle"
              placeholder={t("settings:task_groups.placeholder_en", {
                defaultValue: "e.g. Safety Checks",
              })}
              type="text"
              {...register("name", {
                required: t("validation:required", {
                  defaultValue: "Required",
                }),
              })}
            />
            {errors.name && (
              <Field.ErrorText>{errors.name.message}</Field.ErrorText>
            )}
          </Field.Root>

          <Field.Root invalid={!!errors.name_ar} mt={4}>
            <Field.Label>
              {t("settings:task_groups.name_ar", {
                defaultValue: "Group Name (Arabic)",
              })}{" "}
              *
            </Field.Label>
            <Input
              variant="subtle"
              placeholder={t("settings:task_groups.placeholder_ar", {
                defaultValue: "مثال: فحوصات السلامة",
              })}
              type="text"
              {...register("name_ar", {
                required: t("validation:required", {
                  defaultValue: "Required",
                }),
              })}
            />
            {errors.name_ar && (
              <Field.ErrorText>{errors.name_ar.message}</Field.ErrorText>
            )}
          </Field.Root>

          <Field.Root invalid={!!errors.order} mt={4}>
            <Field.Label>
              {t("settings:task_groups.order", {
                defaultValue: "Order",
              })}{" "}
              *
            </Field.Label>
            <Input
              variant="subtle"
              placeholder={t("settings:task_groups.placeholder_order", {
                defaultValue: "e.g. 1",
              })}
              type="number"
              {...register("order", {
                required: t("validation:required", {
                  defaultValue: "Required",
                }),
                valueAsNumber: true,
                min: { value: 0, message: t("translation:form.not_negative") },
              })}
            />
            {errors.order && (
              <Field.ErrorText>{errors.order.message}</Field.ErrorText>
            )}
          </Field.Root>

          <HStack justifyContent="flex-end" gap={3} mt={6}>
            <Button
              variant="outline"
              size="sm"
              onClick={() => {
                setIsOpen(false);
                reset();
              }}
              disabled={isPending}
            >
              {t("settings:forms.common.cancel", { defaultValue: "Cancel" })}
            </Button>
            <Button
              type="submit"
              variant="solid"
              size="sm"
              loading={isPending}
              disabled={isPending}
            >
              {t("settings:forms.common.add", { defaultValue: "Add" })}
            </Button>
          </HStack>
        </form>
      </BaseDialog>
    </>
  );
}
