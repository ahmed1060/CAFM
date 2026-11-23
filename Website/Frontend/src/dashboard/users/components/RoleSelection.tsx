import {
  Button,
  SimpleGrid,
  Text,
  VStack,
  Icon,
  HStack,
} from "@chakra-ui/react";
import { LuShieldCheck } from "react-icons/lu";
import { Controller } from "react-hook-form";
import type { Control } from "react-hook-form";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import type { UpdateUserPayload } from "../types/users.types";
import { UserRoles as roles } from "../utils/user.constants";
import { useTranslation } from "react-i18next";

interface RoleSelectionProps {
  control: Control<UpdateUserPayload>;
  isEditMode?: boolean;
  isDisabled?: boolean;
}

export default function RoleSelection({
  control,
  isEditMode = false,
  isDisabled = false,
}: RoleSelectionProps) {
  const { t } = useTranslation("users");
  return (
    <BaseCard
      rounded="xl"
      title={
        <HStack gap="2">
          <Icon as={LuShieldCheck} boxSize="6" color="fg.main" />
          <Text>
            {t("add_user.role_selection.title", {
              defaultValue: "Role & Permissions",
            })}
          </Text>
        </HStack>
      }
    >
      <Text fontSize="xs" fontWeight="medium">
        {isEditMode
          ? t("add_user.role_selection.select_role", {
              defaultValue: "Select Role",
            })
          : t("add_user.role_selection.select_role_required", {
              defaultValue: "Select Role *",
            })}
      </Text>
      <Controller
        name="role"
        control={control}
        rules={
          isEditMode
            ? {}
            : {
                required: t("add_user.role_selection.role_error", {
                  defaultValue: "Please select a role",
                }),
              }
        }
        render={({ field, fieldState }) => (
          <>
            <SimpleGrid columns={{ base: 1, md: 2 }} gap="4" mt="4">
              {roles.map((role) => (
                <Button
                  key={role.value}
                  type="button"
                  disabled={isDisabled}
                  variant="outline"
                  p="3"
                  h="auto"
                  w="full"
                  borderRadius="xl"
                  borderWidth="2px"
                  borderColor={
                    field.value === role.value ? "brand.500" : "border.subtle"
                  }
                  bg={field.value === role.value ? "brand.50" : "transparent"}
                  transition="all 0.2s"
                  onClick={() => field.onChange(role.value)}
                  _disabled={{
                    opacity: 0.6,
                    cursor: "not-allowed",
                  }}
                >
                  <VStack align="flex-start" gap="1" w="full">
                    <Text fontWeight="bold" fontSize="sm" color="fg.main">
                      {t(`add_user.role_selection.${role.value}`, {
                        defaultValue: role.label,
                      })}
                    </Text>
                    <Text fontSize="xs" color="fg.muted">
                      {t(`add_user.role_selection.${role.value}_desc`, {
                        defaultValue: role.description,
                      })}
                    </Text>
                  </VStack>
                </Button>
              ))}
            </SimpleGrid>
            {fieldState.error && (
              <Text fontSize="xs" color="red.500" mt="2">
                {fieldState.error.message}
              </Text>
            )}
          </>
        )}
      />
    </BaseCard>
  );
}
