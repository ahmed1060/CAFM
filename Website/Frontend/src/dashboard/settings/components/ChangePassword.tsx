import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseField from "@/core/components/ui/form/BaseField";
import { Button, HStack, VStack } from "@chakra-ui/react";
import { useForm, type SubmitHandler } from "react-hook-form";
import { LuKey } from "react-icons/lu";
import { useChangePasswordMutation } from "@/dashboard/auth/hooks/auth.hooks";
import { PasswordInput } from "@/core/components/ui/form/password-input";

export default function ChangePassword() {
  interface UserPasswordsFormInputs {
    currentPassword: string;
    newPassword: string;
    confirmedPassword: string;
  }
  const {
    register,
    handleSubmit,
    getValues,
    formState: { errors },
  } = useForm<UserPasswordsFormInputs>();

  const { mutate: changePassword, isPending: isUpdating } =
    useChangePasswordMutation();

  const onSubmit: SubmitHandler<UserPasswordsFormInputs> = (data) => {
    changePassword({
      current_password: data.currentPassword,
      password: data.newPassword,
      password_confirmation: data.confirmedPassword,
    });
  };

  return (
    <BaseCard
      title={
        <HStack>
          <LuKey />
          Change Password
        </HStack>
      }
      p="2"
      borderRadius="xl"
    >
      <form onSubmit={handleSubmit(onSubmit)}>
        <VStack pt="4">
          <HStack w="100%" gap="5">
            <BaseField
              label="Current Password"
              invalid={!!errors.currentPassword?.message}
              error={errors.currentPassword?.message}
            >
              <PasswordInput
                flex="1"
                borderRadius="lg"
                variant="subtle"
                {...register("currentPassword", {
                  required: "Current password is required",
                  minLength: {
                    value: 8,
                    message: "Password must be at least 8 characters long",
                  },
                })}
              />
            </BaseField>

            <BaseField
              invalid={!!errors.newPassword?.message}
              error={errors.newPassword?.message}
              label="New Password"
            >
              <PasswordInput
                flex="1"
                borderRadius="lg"
                variant="subtle"
                {...register("newPassword", {
                  required: "New password is required",
                  minLength: {
                    value: 8,
                    message: "Minimum 8 characters required",
                  },
                  validate: {
                    uppercase: (value) =>
                      /[A-Z]/.test(value) ||
                      "At least one uppercase letter required",

                    number: (value) =>
                      /[0-9]/.test(value) || "At least one number required",

                    special: (value) =>
                      /[!@#$%^&*(),.?":{}|<>]/.test(value) ||
                      "At least one special character required",
                  },
                })}
              />
            </BaseField>
          </HStack>

          <HStack w="100%" gap="5" alignItems="start">
            <BaseField
              invalid={!!errors.confirmedPassword?.message}
              error={errors.confirmedPassword?.message}
              label="Confirm New Password"
            >
              <PasswordInput
                flex="1"
                borderRadius="lg"
                variant="subtle"
                {...register("confirmedPassword", {
                  required: "Please confirm your password",
                  validate: (value) =>
                    value === getValues("newPassword") ||
                    "Passwords do not match",
                })}
              />
            </BaseField>
            <BaseField transform="translateY(20px)">
              <Button type="submit" loading={isUpdating} w="100%">
                Change Password
              </Button>
            </BaseField>
          </HStack>
        </VStack>
      </form>
    </BaseCard>
  );
}
