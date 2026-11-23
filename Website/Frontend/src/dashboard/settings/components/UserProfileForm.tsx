import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseField from "@/core/components/ui/form/BaseField";
import { Button, HStack, Input, VStack } from "@chakra-ui/react";
import { Controller, useForm, type SubmitHandler } from "react-hook-form";
import { LuUser } from "react-icons/lu";
import { useEffect, useRef } from "react";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import { useUpdateProfileMutation } from "@/dashboard/auth/hooks/auth.hooks";
export default function UserProfileForm() {
  interface UserProfileFormInputs {
    userName: string;
    userEmail: string;
    userPhone: string;
  }

  const { user } = useAuth();
  const { mutate: updateProfile, isPending: isUpdating } =
    useUpdateProfileMutation();
  const {
    handleSubmit,
    reset,
    control,
    formState: { errors },
  } = useForm<UserProfileFormInputs>({
    defaultValues: {
      userName: "",
      userEmail: "",
      userPhone: "",
    },
  });
  const didHydrateRef = useRef(false);

  useEffect(() => {
    if (!user || didHydrateRef.current) return;

    reset({
      userName: user.data?.full_name ?? user.full_name ?? "",
      userEmail: user.data?.email ?? user.email ?? "",
      userPhone: user.data?.phone ?? user.phone ?? "",
    });
    didHydrateRef.current = true;
  }, [user, reset]);

  const onSubmit: SubmitHandler<UserProfileFormInputs> = (data) => {
    updateProfile({
      name: data.userName,
      email: data.userEmail,
      phone: data.userPhone,
    });
  };
  return (
    <BaseCard
      title={
        <HStack>
          <LuUser />
          User Profile
        </HStack>
      }
      borderRadius="xl"
    >
      <form onSubmit={handleSubmit(onSubmit)}>
        <VStack pt="4">
          <HStack w="100%" gap="5">
            <BaseField
              label="Name"
              error={errors.userName?.message}
              invalid={!!errors.userName?.message}
            >
              <Controller
                name="userName"
                control={control}
                rules={{
                  required: "Name is required",
                }}
                render={({ field }) => (
                  <Input
                    {...field}
                    borderRadius="lg"
                    variant="subtle"
                    type="text"
                  />
                )}
              />
            </BaseField>
            <BaseField
              label="Email"
              error={errors.userEmail?.message}
              invalid={!!errors.userEmail?.message}
            >
              <Controller
                name="userEmail"
                control={control}
                rules={{
                  required: "Email is required",
                }}
                render={({ field }) => (
                  <Input
                    {...field}
                    borderRadius="lg"
                    variant="subtle"
                    type="email"
                  />
                )}
              />
            </BaseField>
          </HStack>

          <HStack w="100%" gap="5" justifyContent="end">
            <BaseField
              label="Phone"
              error={errors.userPhone?.message}
              invalid={!!errors.userPhone?.message}
            >
              <Controller
                name="userPhone"
                control={control}
                rules={{
                  required: "Phone is required",
                }}
                render={({ field }) => (
                  <Input
                    {...field}
                    borderRadius="lg"
                    variant="subtle"
                    type="tel"
                  />
                )}
              />
            </BaseField>

            <Button
              transform="translateY(15px)"
              w="48%"
              type="submit"
              alignSelf="flex-start"
              mt="2"
              loading={isUpdating}
            >
              Save Profile
            </Button>
          </HStack>
        </VStack>
      </form>
    </BaseCard>
  );
}
