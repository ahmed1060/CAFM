import {
  Card,
  type CardRootProps,
  type CardTitleProps,
} from "@chakra-ui/react";
import React from "react";

interface BaseCardProps extends Omit<CardRootProps, "title"> {
  title?: React.ReactNode;
  children?: React.ReactNode;
  titleProps?: CardTitleProps;
  description?: string;
}
export default function BaseCard({
  children,
  title,
  titleProps,
  description,
  ...props
}: BaseCardProps) {
  return (
    <Card.Root {...props} border="none" shadow="xs" bg="bg">
      <Card.Header>
        <Card.Title {...titleProps}>{title}</Card.Title>
        <Card.Description>{description}</Card.Description>
      </Card.Header>
      <Card.Body pt="0.5">{children}</Card.Body>
    </Card.Root>
  );
}
