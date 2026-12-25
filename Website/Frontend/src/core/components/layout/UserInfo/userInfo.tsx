import { Avatar, HStack, Stack, Text } from "@chakra-ui/react";

interface UserInfoProps {
  name?: string;
  email?: string;
  avatar?: string;
  role?: string;
}

export const UserInfo = ({ name, email, avatar, role }: UserInfoProps) => {
  return (
    <Stack gap='8'>
      <HStack key={email} gap='4'>
        <Avatar.Root bg={"blue.500"}>
          <Avatar.Fallback name={name} color={"white"} />
          <Avatar.Image src={avatar} alt="" />
        </Avatar.Root>
        <Stack gap='0'>
          <Text fontWeight='medium' fontSize='sm' textTransform={"capitalize"}>
            {role || "User"}
          </Text>
          <Text color='fg.muted' fontSize='xs'>
            {email}
          </Text>
        </Stack>
      </HStack>
    </Stack>
  );
};
