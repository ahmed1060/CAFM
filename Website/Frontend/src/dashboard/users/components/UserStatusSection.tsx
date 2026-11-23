import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Box, HStack, VStack } from "@chakra-ui/react";
import { Controller } from "react-hook-form";
import type { Control } from "react-hook-form";
import type { UpdateUserPayload } from "../types/users.types";
import { StatusOptions } from "../utils/user.constants";
import { useTranslation } from "react-i18next";

interface UserStatusSectionProps {
  control: Control<UpdateUserPayload>;
  isDisabled?: boolean;
}

export default function UserStatusSection({
  control,
  isDisabled = false,
}: UserStatusSectionProps) {
  const { t } = useTranslation("users");
  return (
    <BaseCard title={t("edit_user.status.title")} rounded="xl">
      <Controller
        name="status"
        control={control}
        render={({ field }) => (
          <HStack gap="3" flexWrap="wrap" pt="1">
            {StatusOptions.map((opt) => {
              const isSelected = field.value === opt.value;
              return (
                <Box key={opt.value} flex="1" minW="150px">
                  <button
                    type="button"
                    disabled={isDisabled}
                    onClick={() => field.onChange(opt.value)}
                    style={{
                      width: "100%",
                      background: "none",
                      border: "none",
                      padding: 0,
                      cursor: isDisabled ? "not-allowed" : "pointer",
                      textAlign: "left",
                      opacity: isDisabled ? 0.6 : 1,
                    }}
                  >
                    <Box
                      borderRadius="xl"
                      border="2px solid"
                      borderColor={isSelected ? `${opt.color}.500` : "border"}
                      bg={isSelected ? `${opt.color}.50` : "bg"}
                      _dark={{
                        bg: isSelected ? `${opt.color}.900/30` : "bg",
                        borderColor: isSelected ? `${opt.color}.400` : "border",
                      }}
                      p="4"
                      transition="all 0.18s ease"
                      _hover={{
                        borderColor: `${opt.color}.400`,
                        shadow: "sm",
                      }}
                      shadow={isSelected ? "sm" : "none"}
                    >
                      <VStack align="start" gap="1">
                        <HStack gap="2">
                          <Box fontSize="sm" fontWeight="bold">
                            {t(`status.${opt.label.toLowerCase()}`, {
                              defaultValue: opt.label,
                            })}
                          </Box>
                        </HStack>
                        <Box fontSize="xs" color="fg.muted">
                          {t(`edit_user.status.${opt.label.toLowerCase()}_desc`, {
                            defaultValue: opt.description,
                          })}
                        </Box>
                      </VStack>
                    </Box>
                  </button>
                </Box>
              );
            })}
          </HStack>
        )}
      />
    </BaseCard>
  );
}
