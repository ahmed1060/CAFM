import { useState } from "react";
import { useFormContext } from "react-hook-form";
import { Box, Button, HStack } from "@chakra-ui/react";
import { priorityOptions } from "../../utils/requests.constants";
import { useTranslation } from "react-i18next";
import BaseField from "@/core/components/ui/form/BaseField";
import { useEnumOptions } from "@/core/hooks/useEnumLabels";

export default function PriorityOptions() {
  const { t } = useTranslation("requests");
  const priorities = useEnumOptions(priorityOptions);
  const [selectedOption, setSelectedOption] = useState<number | null>(null);

  const {
    setValue,
    register,
    formState: { errors },
  } = useFormContext();
  return (
    <BaseField
      label={t("corrective.create.form.priority")}
      error={errors.priority?.message as string}
    >
      {/* hidden input for validation */}
      <input
        type="hidden"
        {...register("priority", {
          required: t("corrective.create.validation.priority_required"),
        })}
      />

      <HStack
        w="full"
        alignItems="center"
        justifyContent="space-between"
        gap={4}
      >
        {priorities.map((option) => (
          <Box
            key={option.value}
            w="full"
            border={`2px solid`}
            rounded="lg"
            overflow="hidden"
            borderColor={
              selectedOption === option.value ? `${option.color}.500` : "gray.300"
            }
            bg={selectedOption === option.value ? `${option.color}.50` : ""}
          >
            <Button
              fontWeight={"medium"}
              fontSize={{
                base: "10px",
                md: "sm",
                lg: "md",
              }}
              color={
                selectedOption === option.value
                  ? `${option.color}.500`
                  : "gray.500"
              }
              w="full"
              variant="ghost"
              onClick={() => {
                setSelectedOption(option.value);
                setValue("priority", option.value, {
                  shouldValidate: true,
                });
              }}
            >
              {option.title}
            </Button>
          </Box>
        ))}
      </HStack>
    </BaseField>
  );
}
